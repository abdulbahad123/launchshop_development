<?php

namespace Tests\Unit;

use App\Models\User;
use Illuminate\Http\Request;
use Tests\TestCase;

class TemplatePreviewUrlTest extends TestCase
{
    public function test_preview_template_uses_path_url_by_default_and_subdomain_for_non_templates(): void
    {
        $request = Request::create('https://launchshop.in/', 'GET');
        $this->app->instance('request', $request);

        $template = new User();
        $template->username = 'grocery';
        $template->preview_template = 1;

        $regularUser = new User();
        $regularUser->username = 'acme';
        $regularUser->preview_template = 0;

        $this->assertSame('https://launchshop.in/grocery', detailsUrl($template));
        $this->assertSame('https://acme.launchshop.in', detailsUrl($regularUser));
    }
}
