<?php

namespace App\Http\Controllers\User;

use App\Exports\PorductOrderExport;
use App\Http\Controllers\Controller;
use App\Http\Helpers\BasicMailer;
use App\Http\Helpers\Common;
use App\Models\BasicExtended;
use App\Models\Customer;
use App\Models\User\Language;
use App\Models\User\ProductVariantOption;
use App\Models\User\UserEmailTemplate;
use App\Models\User\UserItem;
use App\Models\User\UserOfflineGateway;
use App\Models\User\UserOrder;
use App\Models\User\UserOrderItem;
use App\Models\User\UserPaymentGeteway;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\Validator;
use Maatwebsite\Excel\Facades\Excel;
use PDF;
use App\Models\User\BasicSetting;
use App\Models\User\UserCurrency;

class ItemOrderController extends Controller
{
    public function all(Request $request)
    {
        $data = $this->getOrderData($request);
        return view('user.item.order.index', $data);
    }

    public function pending(Request $request)
    {
        $data = $this->getOrderData($request, 'pending');
        return view('user.item.order.index', $data);
    }

    public function processing(Request $request)
    {
        $data = $this->getOrderData($request, 'processing');
        return view('user.item.order.index', $data);
    }

    public function completed(Request $request)
    {
        $data = $this->getOrderData($request, 'completed');
        return view('user.item.order.index', $data);
    }

    public function rejected(Request $request)
    {
        $data = $this->getOrderData($request, 'rejected');
        return view('user.item.order.index', $data);
    }

    public function status(Request $request)
    {
        $root_user = Auth::guard('web')->user();
        $user_id = $root_user->id;
        $po = UserOrder::find($request->order_id);

        //add to stock if order is rejected
        if ($request->order_status == 'rejected') {
            //get order items
            $order_items = UserOrderItem::where([['user_order_id', $po->id], ['user_id', $user_id]])->get();
            foreach ($order_items as $order_item) {
                if (!is_null($order_item->variations)) {
                    $order_variations = json_decode($order_item->variations, true);
                    foreach ($order_variations as $order_variation) {
                        $option = ProductVariantOption::where('id', $order_variation['option_id'])->first();
                        if ($option) {
                            $option->stock = $option->stock + $order_item->qty;
                            $option->save();
                        }
                    }
                } else {
                    $product = UserItem::where('id', $order_item->item_id)->first();
                    $product->stock = $product->stock + $order_item->qty;
                    $product->save();
                }
            }
        }
        $po->order_status = $request->order_status;
        $po->save();

        if ($request->order_status == 'processing') {
            \App\Http\Controllers\User\ShippingGatewayController::createShiprocketOrder($po, $user_id);
        }

        //get customer information
        $customer = Customer::where('id', $po->customer_id)->first();
        if ($customer) {
            $f_name = $customer->first_name;
            $l_name = $customer->last_name;
            $email = $customer->email;
        } else {
            $f_name = $po->billing_fname;
            $l_name = $po->billing_lname;
            $email = $po->billing_email;
        }

        //reove pervious invoice and generate a new
        @unlink(public_path('assets/front/invoices/') . $po->invoice_number);
        $invoice = Common::generateInvoice($po, $root_user);
        $po->update(['invoice_number' => $invoice]);

        // Send order status notification to customer's billing email
        Common::sendOrderStatusEmail($po, $root_user, $request->order_status);

        Session::flash('success', __('Updated Successfully'));
        return back();
    }

    public function mail(Request $request)
    {
        $rules = [
            'email' => 'required',
            'subject' => 'required',
            'message' => 'required'
        ];
        $validator = Validator::make($request->all(), $rules);
        if ($validator->fails()) {
            $validator->getMessageBag()->add('error', 'true');
            return response()->json($validator->errors());
        }
        $be = BasicExtended::first();
        $sub = $request->subject;
        $msg = $request->message;
        $to = $request->email;

        // Verify recipient belongs to an order of the authenticated merchant to prevent open relay abuse
        $merchantId = Auth::guard('web')->id();
        $isCustomer = UserOrder::where('user_id', $merchantId)
            ->where(function($q) use ($to) {
                $q->where('billing_email', $to)
                  ->orWhere('shipping_email', $to);
            })->exists();

        if (!$isCustomer && !Auth::guard('admin')->check()) {
            return response()->json(['error' => __('Recipient is not a customer of your store.')], 403);
        }

        /******** Send mail to user ********/
        $data = [];
        $data['smtp_status'] = $be->is_smtp;
        $data['smtp_host'] = $be->smtp_host;
        $data['smtp_port'] = $be->smtp_port;
        $data['encryption'] = $be->encryption;
        $data['smtp_username'] = $be->smtp_username;
        $data['smtp_password'] = $be->smtp_password;

        //mail info in array
        $data['from_mail'] = $be->from_mail;
        $data['recipient'] = $to;
        $data['subject'] = $sub;
        $data['body'] = $msg;
        BasicMailer::sendMail($data);

        Session::flash('success', __('Sent successfully'));
        return "success";
    }

    public function details($id)
    {
        $userId = Auth::guard('web')->user()->id;
        $itemLang = Language::where([['dashboard_default', 1], ['user_id', $userId]])->select('id')->first();
        $order = UserOrder::where('id', $id)->where('user_id', $userId)->firstOrFail();
        return view('user.item.order.details', compact('order', 'itemLang'));
    }

    public function updateAddress(Request $request)
    {
        $request->validate([
            'order_id' => 'required',
            'shipping_address' => 'required',
        ]);

        $user_id = Auth::guard('web')->user()->id;
        $order = UserOrder::where('id', $request->order_id)->where('user_id', $user_id)->firstOrFail();

        $order->shipping_address = $request->shipping_address;
        if ($request->filled('shipping_city')) {
            $order->shipping_city = $request->shipping_city;
        }
        if ($request->filled('shipping_state')) {
            $order->shipping_state = $request->shipping_state;
        }
        if ($request->filled('billing_address')) {
            $order->billing_address = $request->billing_address;
        }
        if ($request->filled('billing_city')) {
            $order->billing_city = $request->billing_city;
        }
        if ($request->filled('billing_state')) {
            $order->billing_state = $request->billing_state;
        }
        $order->save();

        if ($order->order_status == 'processing') {
            \App\Http\Controllers\User\ShippingGatewayController::createShiprocketOrder($order, $user_id);
        }

        if (!Session::has('warning')) {
            Session::flash('success', __('Order address updated successfully!'));
        }
        return back();
    }


    public function bulkOrderDelete(Request $request)
    {
        $ids = (array) $request->ids;
        $userId = Auth::guard('web')->user()->id;

        foreach ($ids as $id) {
            $order = UserOrder::where('id', $id)->where('user_id', $userId)->firstOrFail();
            @unlink(public_path('assets/front/invoices/') . $order->invoice_number);
            @unlink(public_path('assets/front/receipt/') . $order->receipt);
            foreach ($order->orderitems as $item) {
                $item->delete();
            }
            $order->delete();
        }

        Session::flash('success', __('Deleted successfully'));
        return "success";
    }

    public function orderDelete(Request $request)
    {
        $userId = Auth::guard('web')->user()->id;
        $order = UserOrder::where('id', $request->order_id)->where('user_id', $userId)->firstOrFail();
        @unlink(public_path('assets/front/invoices/') . $order->invoice_number);
        @unlink(public_path('assets/front/receipt/') . $order->receipt);
        foreach ($order->orderitems as $item) {
            $item->delete();
        }
        $order->delete();

        Session::flash('success', __('Deleted successfully'));
        return back();
    }

    public function report(Request $request)
    {
        $userId = Auth::guard('web')->user()->id;
        $range = $request->get('range', '');
        $fromDate = $request->from_date;
        $toDate = $request->to_date;
        $paymentStatus = $request->payment_status;
        $orderStatus = $request->order_status;
        $paymentMethod = $request->payment_method;

        if ($range === 'today') {
            $fromDate = Carbon::today()->format('Y-m-d');
            $toDate = Carbon::today()->format('Y-m-d');
        } elseif ($range === 'yesterday') {
            $fromDate = Carbon::yesterday()->format('Y-m-d');
            $toDate = Carbon::yesterday()->format('Y-m-d');
        } elseif ($range === '7') {
            $fromDate = Carbon::now()->subDays(6)->format('Y-m-d');
            $toDate = Carbon::now()->format('Y-m-d');
        } elseif ($range === '30') {
            $fromDate = Carbon::now()->subDays(29)->format('Y-m-d');
            $toDate = Carbon::now()->format('Y-m-d');
        } elseif ($range === 'all') {
            $fromDate = null;
            $toDate = null;
        }

        $query = UserOrder::where('user_id', $userId);

        if (!empty($fromDate)) {
            $query->whereDate('created_at', '>=', Carbon::parse($fromDate));
        }
        if (!empty($toDate)) {
            $query->whereDate('created_at', '<=', Carbon::parse($toDate));
        }
        if (!empty($paymentMethod)) {
            $query->where('method', $paymentMethod);
        }
        if (!empty($paymentStatus)) {
            $query->where('payment_status', $paymentStatus);
        }
        if (!empty($orderStatus)) {
            $query->where('order_status', $orderStatus);
        }

        $query->select('id', 'order_number', 'billing_fname', 'billing_email', 'billing_number', 'billing_city', 'billing_country', 'shipping_fname', 'shipping_email', 'shipping_number', 'shipping_city', 'shipping_country', 'method', 'shipping_method', 'cart_total', 'discount', 'tax', 'shipping_charge', 'total', 'created_at', 'payment_status', 'order_status')
            ->orderBy('id', 'DESC');

        // Cache filtered orders in session for instant CSV/PDF export
        Session::put('item_orders_report', (clone $query)->get());

        $data['total'] = (clone $query)->sum('total') + (clone $query)->sum('shipping_charge');
        $data['discount'] = (clone $query)->sum('discount');
        $data['shipping_charge'] = (clone $query)->sum('shipping_charge');
        $data['tax'] = (clone $query)->sum('tax');
        $data['orders'] = $query->paginate(10);
        $data['range'] = $range;
        $data['fromDate'] = $fromDate;
        $data['toDate'] = $toDate;

        $data['onPms'] = UserPaymentGeteway::where('status', 1)->where('user_id', $userId)->get();
        $data['offPms'] = UserOfflineGateway::where('user_id', $userId)->get();

        return view('user.item.order.report', $data);
    }

    public function exportReport(Request $request)
    {
        $userId = Auth::guard('web')->user()->id;
        $orders = Session::get('item_orders_report');

        if (empty($orders) || count($orders) == 0) {
            $orders = UserOrder::where('user_id', $userId)
                ->orderBy('id', 'DESC')
                ->get();
        }

        if (empty($orders) || count($orders) == 0) {
            Session::flash('warning', __('There are no orders available to export'));
            return back();
        }

        $format = strtolower($request->get('format', 'csv'));

        if ($format === 'pdf') {
            $user = Auth::guard('web')->user();
            $userBs = BasicSetting::where('user_id', $userId)->first();
            $fromDate = $request->get('from_date');
            $toDate = $request->get('to_date');
            $range = $request->get('range');
            if ($range === 'today') {
                $rangeLabel = 'Today (' . Carbon::today()->format('d M Y') . ')';
            } elseif ($range === 'yesterday') {
                $rangeLabel = 'Yesterday (' . Carbon::yesterday()->format('d M Y') . ')';
            } elseif ($range === '7') {
                $rangeLabel = 'Last 7 Days';
            } elseif ($range === '30') {
                $rangeLabel = 'Last 30 Days';
            } elseif ($range === 'all') {
                $rangeLabel = 'All Time';
            } elseif (!empty($fromDate) && !empty($toDate)) {
                $rangeLabel = $fromDate . ' to ' . $toDate;
            } else {
                $rangeLabel = 'All Orders';
            }

            $data = [
                'orders' => $orders,
                'user' => $user,
                'userBs' => $userBs,
                'rangeLabel' => $rangeLabel,
                'totalRevenue' => $orders->sum('total'),
                'totalCart' => $orders->sum('cart_total'),
                'totalTax' => $orders->sum('tax'),
                'totalShipping' => $orders->sum('shipping_charge'),
                'totalDiscount' => $orders->sum('discount'),
                'generatedAt' => Carbon::now()->format('d M Y, h:i A'),
            ];

            $pdf = PDF::setOptions([
                'isHtml5ParserEnabled' => true,
                'isRemoteEnabled' => true,
                'defaultFont' => 'DejaVu Sans',
                'isFontSubsettingEnabled' => true,
                'logOutputFile' => storage_path('logs/log.htm'),
                'tempDir' => storage_path('logs/')
            ])->loadView('pdf.sales_report', $data)->setPaper('a4', 'landscape');

            return $pdf->download('sales-report-' . Carbon::now()->format('Y-m-d') . '.pdf');
        }

        return Excel::download(new PorductOrderExport($orders), 'sales-report-' . Carbon::now()->format('Y-m-d') . '.csv');
    }

    public function completedOrdersPdf(Request $request)
    {
        $userId = Auth::guard('web')->user()->id;
        $user = Auth::guard('web')->user();
        $userBs = BasicSetting::where('user_id', $userId)->first();
        $keywords = Common::get_keywords() ?: [];

        $query = UserOrder::with('orderitems')
            ->where('user_id', $userId)
            ->where(function ($q) {
                $q->whereRaw('LOWER(order_status) = ?', ['completed']);
            })
            ->where(function ($q) {
                $q->whereRaw('LOWER(payment_status) = ?', ['completed']);
            });

        // Apply date range filter if provided
        $filteredQuery = $this->applyRangeFilter($query, $request);

        $range = $request->get('range', 'all');
        $rangeLabel = 'All Time';
        if ($range === 'today') {
            $rangeLabel = 'Today (' . Carbon::today()->format('d M Y') . ')';
        } elseif ($range === 'yesterday') {
            $rangeLabel = 'Yesterday (' . Carbon::yesterday()->format('d M Y') . ')';
        } elseif ($range === '7') {
            $rangeLabel = 'Last 7 Days (' . Carbon::now()->subDays(6)->format('d M Y') . ' to ' . Carbon::now()->format('d M Y') . ')';
        } elseif ($range === '30') {
            $rangeLabel = 'Last 30 Days (' . Carbon::now()->subDays(29)->format('d M Y') . ' to ' . Carbon::now()->format('d M Y') . ')';
        } elseif ($range === '90') {
            $rangeLabel = 'Last 90 Days';
        } elseif ($range === '365') {
            $rangeLabel = 'This Year (' . Carbon::now()->format('Y') . ')';
        } elseif ($range === 'custom') {
            $s = $request->get('start_date');
            $e = $request->get('end_date');
            if ($s && $e) {
                $rangeLabel = 'Custom Range (' . Carbon::parse($s)->format('d M Y') . ' to ' . Carbon::parse($e)->format('d M Y') . ')';
            } else {
                $rangeLabel = 'Custom Range';
            }
        }

        if ($request->filled('search')) {
            $filteredQuery->where('order_number', $request->search);
        }

        $orders = $filteredQuery->orderBy('id', 'DESC')->get();

        if ($orders->isEmpty()) {
            Session::flash('warning', __('No completed orders with completed payment status found to download.'));
            return back();
        }

        $totalRevenue = $orders->sum('total');
        $totalTax = $orders->sum('tax');
        $totalShipping = $orders->sum('shipping_charge');
        $totalDiscount = $orders->sum('discount');

        $userCurrency = UserCurrency::where('is_default', 1)->where('user_id', $userId)->first();
        if (!$userCurrency) {
            $userCurrency = UserCurrency::where('user_id', $userId)->first();
        }

        $data = [
            'orders' => $orders,
            'user' => $user,
            'userBs' => $userBs,
            'userCurrency' => $userCurrency,
            'keywords' => $keywords,
            'rangeLabel' => $rangeLabel,
            'totalRevenue' => $totalRevenue,
            'totalTax' => $totalTax,
            'totalShipping' => $totalShipping,
            'totalDiscount' => $totalDiscount,
            'generatedAt' => Carbon::now()->format('d M Y, h:i A'),
        ];

        $pdf = PDF::setOptions([
            'isHtml5ParserEnabled' => true,
            'isRemoteEnabled' => true,
            'defaultFont' => 'DejaVu Sans',
            'isFontSubsettingEnabled' => true,
            'logOutputFile' => storage_path('logs/log.htm'),
            'tempDir' => storage_path('logs/')
        ])->loadView('pdf.completed_orders_history', $data)->setPaper('a4', 'portrait');

        return $pdf->download('shipping-labels-' . Carbon::now()->format('Y-m-d') . '.pdf');
    }

    public function bulkOrderProcessing(Request $request)
    {
        $root_user = Auth::guard('web')->user();
        $user_id = $root_user->id;
        $ids = $request->ids;

        if (empty($ids)) {
            return response()->json(['status' => 'warning', 'message' => 'No orders selected.']);
        }

        $successCount = 0;
        $warnings = [];

        foreach ($ids as $id) {
            $po = UserOrder::find($id);
            if (!$po) {
                continue;
            }

            // Update order status to 'processing'
            $po->order_status = 'processing';
            $po->save();

            // Call createShiprocketOrder (it flashes warning to session if it fails)
            Session::forget('warning'); // clear before call
            \App\Http\Controllers\User\ShippingGatewayController::createShiprocketOrder($po, $user_id);
            
            if (Session::has('warning')) {
                $warnings[] = "#" . $po->order_number . ": " . Session::get('warning');
                Session::forget('warning'); // clear after capturing
            } else {
                $successCount++;
            }

            // remove previous invoice and generate a new one
            @unlink(public_path('assets/front/invoices/') . $po->invoice_number);
            $invoice = Common::generateInvoice($po, $root_user);
            $po->update(['invoice_number' => $invoice]);

            // send order status update email to billing email
            try {
                Common::sendOrderStatusEmail($po, $root_user, 'processing');
            } catch (\Exception $mailEx) {
                \Log::error('Bulk processing mail send failed: ' . $mailEx->getMessage());
            }
        }

        if (count($warnings) > 0) {
            $compiledWarning = "Processed " . $successCount . " orders successfully. Errors occurred in " . count($warnings) . " orders:<br>" . implode("<br>", $warnings);
            Session::flash('warning', $compiledWarning);
            return response()->json(['status' => 'warning', 'message' => $compiledWarning]);
        }

        Session::flash('success', __('Bulk orders processed successfully'));
        return response()->json(['status' => 'success']);
    }

    private function getOrderData(Request $request, $status = null)
    {
        $search = $request->search;
        $userId = Auth::guard('web')->user()->id;

        $baseQuery = UserOrder::where('user_id', $userId);
        $filteredQuery = $this->applyRangeFilter(clone $baseQuery, $request);

        $data['totalOrders'] = (clone $filteredQuery)->count();
        $data['totalRevenue'] = (clone $filteredQuery)->where('payment_status', 'Completed')->sum('total');
        $data['pendingOrders'] = (clone $filteredQuery)->where('order_status', 'pending')->count();
        $data['completedOrders'] = (clone $filteredQuery)->where('order_status', 'completed')->count();

        $listQuery = clone $filteredQuery;
        if ($status) {
            $listQuery->where('order_status', $status);
        }

        $data['orders'] = $listQuery
            ->when($search, function ($query, $search) {
                return $query->where('order_number', $search);
            })
            ->orderBy('id', 'DESC')
            ->paginate(10);

        return $data;
    }

    private function applyRangeFilter($query, Request $request)
    {
        $range = $request->get('range', 'all');
        if ($range === 'all') {
            return $query;
        }

        $startDate = null;
        $endDate = null;

        if ($range === 'today') {
            $startDate = Carbon::today()->startOfDay();
            $endDate = Carbon::today()->endOfDay();
        } elseif ($range === 'yesterday') {
            $startDate = Carbon::yesterday()->startOfDay();
            $endDate = Carbon::yesterday()->endOfDay();
        } elseif ($range === '7') {
            $startDate = Carbon::now()->subDays(6)->startOfDay();
            $endDate = Carbon::now()->endOfDay();
        } elseif ($range === '30') {
            $startDate = Carbon::now()->subDays(29)->startOfDay();
            $endDate = Carbon::now()->endOfDay();
        } elseif ($range === '90') {
            $startDate = Carbon::now()->subDays(89)->startOfDay();
            $endDate = Carbon::now()->endOfDay();
        } elseif ($range === '365') {
            $startDate = Carbon::now()->startOfYear();
            $endDate = Carbon::now()->endOfYear();
        } elseif ($range === 'custom') {
            $startStr = $request->get('start_date');
            $endStr = $request->get('end_date');
            if ($startStr && $endStr) {
                $startDate = Carbon::parse($startStr)->startOfDay();
                $endDate = Carbon::parse($endStr)->endOfDay();
            }
        }

        if ($startDate && $endDate) {
            $query->whereBetween('created_at', [$startDate, $endDate]);
        }

        return $query;
    }
}
