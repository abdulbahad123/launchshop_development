# 90-Day Wildcard SSL Renewal Guide (`*.launchshop.in` + `launchshop.in`)

This guide covers renewing and installing your free Let's Encrypt wildcard SSL certificate (`*.launchshop.in` and `launchshop.in`) on cPanel (`s3508` / `bazaarwa`) using `acme.sh` (already installed in `/home/bazaarwa/.acme.sh`).

- **Current Certificate Validity:** `Dec 1, 2026` -> **`Mar 1, 2027`**
- **Recommended Renewal Window:** Renew ~**10–15 days before expiry** (around **mid-February 2027**, then every 90 days)
- **Prerequisite:** Only needed if you keep `ns1`–`ns4.mysecurecloudhost.com` nameservers. *(If you move DNS to Cloudflare Free with SSL mode set to **Full**, Cloudflare renews wildcard SSL automatically and you will not need these 90-day steps.)*

---

## Step 1: Check Current Certificate Status

Open **cPanel -> Terminal** and check the current certificate dates:

```bash
~/.acme.sh/acme.sh --list
```

*(Optional check from server terminal against live HTTPS:)*
```bash
echo | openssl s_client -connect 190.92.174.87:443 -servername grocery.launchshop.in 2>/dev/null | openssl x509 -noout -dates
```

---

## Step 2: Remove Old `_acme-challenge` TXT Records (Important)

1. Open **cPanel -> Zone Editor -> Manage** next to **`launchshop.in`**.
2. Type `_acme-challenge` in **Filter by name**.
3. **Delete** any old `_acme-challenge.launchshop.in.` `TXT` records from previous renewals.
   - *Why:* cPanel requires all `TXT` records with the same name to use the **exact same TTL**, and old challenge values should not pile up.

---

## Step 3: Request New DNS-01 Challenge Tokens

In **cPanel -> Terminal**, run:

```bash
~/.acme.sh/acme.sh --renew -d '*.launchshop.in' -d 'launchshop.in' --yes-I-know-dns-manual-mode-enough-go-ahead-please --force
```

> **Optional — Rotate Private Key During Renewal:**
> To generate a brand-new private key as well, add `--always-force-new-domain-key` (or run `mv ~/.acme.sh/'*.launchshop.in_ecc' ~/.acme.sh/old_launchshop_ecc_$(date +%F)` and run `--issue -d '*.launchshop.in' -d 'launchshop.in' --dns --yes-I-know-dns-manual-mode-enough-go-ahead-please` instead).

`acme.sh` will print **two** `TXT` values for `_acme-challenge.launchshop.in`, for example:

```text
Domain: '_acme-challenge.launchshop.in'
TXT value: '<VALUE_1>'

Domain: '_acme-challenge.launchshop.in'
TXT value: '<VALUE_2>'
```

Keep that Terminal tab open.

---

## Step 4: Add Both TXT Records in cPanel Zone Editor

1. Back in **cPanel -> Zone Editor -> Manage (`launchshop.in`)**, click **+ Add Record -> Add "TXT" Record** for **both** values shown in Step 3:
   - **Record 1:**
     - **Name:** `_acme-challenge.launchshop.in.`
     - **TTL:** `7200` *(use the same TTL for every `_acme-challenge` TXT row)*
     - **Type:** `TXT`
     - **Record:** `<VALUE_1>`
   - **Record 2:**
     - **Name:** `_acme-challenge.launchshop.in.`
     - **TTL:** `7200`
     - **Type:** `TXT`
     - **Record:** `<VALUE_2>`
2. Click **Save Record** for each.

---

## Step 5: Verify DNS Propagation & Complete Certificate Issuance

Wait **1–2 minutes**, then run this in **cPanel -> Terminal** to confirm Google DNS sees **both** new TXT values:

```bash
dig +short TXT _acme-challenge.launchshop.in @8.8.8.8
```

Once **both** `<VALUE_1>` and `<VALUE_2>` appear in the output, run:

```bash
~/.acme.sh/acme.sh --renew -d '*.launchshop.in' -d 'launchshop.in' --yes-I-know-dns-manual-mode-enough-go-ahead-please
```

Look for **`Cert success.`** at the bottom.

---

## Step 6: Install the New Certificate onto Both `launchshop.in` and `*.launchshop.in`

Because `uapi` CLI splits raw `=` / `+` characters in PEM strings and `acme.sh`'s `cpanel_uapi` hook passes `_wildcard_.launchshop.in` instead of `*.launchshop.in`, run this Python 3.6 script in **cPanel -> Terminal** to URL-encode and install onto **both** domains cleanly:

```bash
python3 -c "
import subprocess, urllib.parse
d = '/home/bazaarwa/.acme.sh/*.launchshop.in_ecc'
read = lambda p: urllib.parse.quote(open(p).read(), safe='')
for dom in ['launchshop.in', '*.launchshop.in']:
    cmd = [
        'uapi', 'SSL', 'install_ssl',
        'domain=' + urllib.parse.quote(dom, safe=''),
        'cert=' + read(d + '/*.launchshop.in.cer'),
        'key=' + read(d + '/*.launchshop.in.key'),
        'cabundle=' + read(d + '/ca.cer'),
    ]
    print('=== Installing:', dom, '===')
    print(subprocess.check_output(cmd, universal_newlines=True))
"
```

Confirm both outputs show **`status: 1`** and:
`The certificate was successfully installed on the domain “*.launchshop.in”.`

---

## Step 7: Final Verification & Cleanup

1. Wait ~10–15 seconds for Apache/LiteSpeed to reload, then verify the new expiry date:
   ```bash
   echo | openssl s_client -connect 190.92.174.87:443 -servername grocery.launchshop.in 2>/dev/null | openssl x509 -noout -dates -ext subjectAltName
   ```
2. Open **`https://launchshop.in`** and **`https://grocery.launchshop.in`** in an Incognito browser tab to confirm valid HTTPS with no warnings.
3. *(Optional)* In **cPanel -> Zone Editor -> `launchshop.in`**, delete the temporary `_acme-challenge.launchshop.in.` TXT rows until the next 90-day renewal.

---

## Troubleshooting Quick Reference

| Error | Cause | Fix |
|---|---|---|
| `mismatched TTL values (300 and 7200)` in Zone Editor | Another `_acme-challenge.launchshop.in.` TXT record exists with TTL `7200` | Delete old `_acme-challenge` TXT rows first, or set all rows to TTL `7200` |
| `Invalid base64: must be a multiple of 4` from `uapi` | Raw `=`/`+` passed without URL encoding | Use the `python3` snippet in Step 6 (which calls `urllib.parse.quote`) |
| `TypeError: __init__() got an unexpected keyword argument 'text'` | Server runs Python 3.6 | Keep `universal_newlines=True` (already used in Step 6) |
| `DNS problem: NXDOMAIN looking up TXT` during `--renew` | TXT record not yet propagated or typo in Name | Wait 1–2 mins and confirm `dig +short TXT _acme-challenge.launchshop.in @8.8.8.8` prints both values |

