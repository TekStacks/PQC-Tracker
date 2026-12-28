<#
.SYNOPSIS
  Read-only TLS and certificate inventory for a list of hosts YOU supply.

.DESCRIPTION
  For each target it opens one normal TLS handshake (what a browser does),
  records the negotiated TLS version, cipher and the server certificate
  details, then disconnects. It sends no application data, changes nothing,
  and does not scan ports or enumerate ciphers. It only connects to hosts
  listed in the targets file.

  Works in Windows PowerShell 5.1 and PowerShell 7. Nothing to install.

  Limits compared with the bash/OpenSSL version (tls-inventory.sh):
  - .NET does not report the key exchange group (X25519, P-256, ML-KEM), so it
    cannot test post-quantum hybrid key exchange. Use the bash script for that.
  - STARTTLS ports (SMTP 25/587, IMAP 143, POP3 110, LDAP 389, FTP 21,
    MySQL 3306, Postgres 5432) are skipped. Use the bash script for those.
  - Windows 11 / Server 2022 disable TLS 1.0 and 1.1 on the client side, so a
    server that only speaks old TLS shows as a handshake error here.

.PARAMETER TargetsFile
  CSV with columns host,port,system,owner,vendor,protects,vendor_run,starttls.
  Only host is required. Port defaults to 443. The header line is optional.
  Lines starting with # are skipped.

.EXAMPLE
  powershell -ExecutionPolicy Bypass -File .\tls-inventory.ps1 .\targets.csv
.PARAMETER TrackerUrl
  Optional. Full endpoint of the findings tracker API. When set, the rows are
  POSTed as one JSON array (keys = the CSV column names) after the CSV is
  written. Off by default. https only, except localhost.

.PARAMETER TrackerToken
  API token, sent as "Authorization: Bearer <token>". If omitted the script
  reads $env:TRACKER_TOKEN, then prompts without echoing.

.EXAMPLE
  .\tls-inventory.ps1 .\targets.csv .\results.csv -TimeoutSeconds 15
.EXAMPLE
  .\tls-inventory.ps1 .\targets.csv -TrackerUrl https://tracker.example.org/api/findings
#>
[CmdletBinding()]
param(
    [Parameter(Mandatory = $true, Position = 0)][string]$TargetsFile,
    [Parameter(Position = 1)][string]$OutFile = (".\tls-inventory-{0}.csv" -f (Get-Date -Format 'yyyyMMdd-HHmm')),
    [int]$TimeoutSeconds = 10,
    [string]$TrackerUrl,
    [string]$TrackerToken
)

$ErrorActionPreference = 'Stop'

# Certificate callback compiled as C# so it runs safely on any thread.
# It accepts every certificate (we are inventorying, not trusting) and
# remembers what Windows thought was wrong with it.
if (-not ('TlsInventoryCallback' -as [type])) {
    Add-Type -TypeDefinition @"
using System;
using System.Net.Security;
using System.Security.Cryptography.X509Certificates;
public static class TlsInventoryCallback {
    public static SslPolicyErrors LastErrors;
    public static string LastChainStatus;
    public static bool Accept(object sender, X509Certificate cert, X509Chain chain, SslPolicyErrors errors) {
        LastErrors = errors;
        LastChainStatus = "";
        if (chain != null) {
            foreach (X509ChainStatus s in chain.ChainStatus) {
                if (LastChainStatus.Length > 0) LastChainStatus += "; ";
                LastChainStatus += s.Status.ToString();
            }
        }
        return true;
    }
    public static RemoteCertificateValidationCallback Callback { get { return Accept; } }
}
"@
}

$columns = 'host', 'port', 'system', 'owner', 'vendor', 'protects', 'vendor_run', 'starttls'
$starttlsPorts = 21, 25, 110, 143, 389, 587, 3306, 5432
$scanDate = (Get-Date).ToUniversalTime().ToString('yyyy-MM-dd')
$tool = "tls-inventory.ps1 / PowerShell $($PSVersionTable.PSVersion)"

$lines = @(Get-Content -LiteralPath $TargetsFile | Where-Object { $_.Trim() -and -not $_.TrimStart().StartsWith('#') })
if ($lines.Count -gt 0 -and $lines[0] -match '^\s*"?host"?\s*(,|$)') { $lines = @($lines | Select-Object -Skip 1) }
$targets = @($lines | ConvertFrom-Csv -Header $columns)

function Get-InnerMessage($err) {
    $e = $err.Exception
    while ($e.InnerException) { $e = $e.InnerException }
    return $e.Message
}

# The certificate fields below are written as OpenSSL prints them, so a host
# scanned by either script records the same key type, signature algorithm,
# issuer, subject and SANs.

# OpenSSL's short names for the attribute types seen in certificate names.
$nameAttributes = @{
    '2.5.4.3' = 'CN'; '2.5.4.4' = 'SN'; '2.5.4.5' = 'serialNumber'; '2.5.4.6' = 'C'; '2.5.4.7' = 'L'
    '2.5.4.8' = 'ST'; '2.5.4.9' = 'street'; '2.5.4.10' = 'O'; '2.5.4.11' = 'OU'; '2.5.4.12' = 'title'
    '2.5.4.13' = 'description'; '2.5.4.15' = 'businessCategory'; '2.5.4.17' = 'postalCode'
    '2.5.4.42' = 'GN'; '2.5.4.43' = 'initials'; '2.5.4.44' = 'generationQualifier'; '2.5.4.46' = 'dnQualifier'
    '2.5.4.65' = 'pseudonym'; '2.5.4.97' = 'organizationIdentifier'; '1.2.840.113549.1.9.1' = 'emailAddress'
    '0.9.2342.19200300.100.1.1' = 'UID'; '0.9.2342.19200300.100.1.25' = 'DC'
    '1.3.6.1.4.1.311.60.2.1.1' = 'jurisdictionL'; '1.3.6.1.4.1.311.60.2.1.2' = 'jurisdictionST'
    '1.3.6.1.4.1.311.60.2.1.3' = 'jurisdictionC'
}

# OpenSSL's names for signature algorithms.
$signatureNames = @{
    '1.2.840.113549.1.1.4' = 'md5WithRSAEncryption'; '1.2.840.113549.1.1.5' = 'sha1WithRSAEncryption'
    '1.2.840.113549.1.1.10' = 'rsassaPss'; '1.2.840.113549.1.1.11' = 'sha256WithRSAEncryption'
    '1.2.840.113549.1.1.12' = 'sha384WithRSAEncryption'; '1.2.840.113549.1.1.13' = 'sha512WithRSAEncryption'
    '1.2.840.113549.1.1.14' = 'sha224WithRSAEncryption'; '1.2.840.10045.4.1' = 'ecdsa-with-SHA1'
    '1.2.840.10045.4.3.1' = 'ecdsa-with-SHA224'; '1.2.840.10045.4.3.2' = 'ecdsa-with-SHA256'
    '1.2.840.10045.4.3.3' = 'ecdsa-with-SHA384'; '1.2.840.10045.4.3.4' = 'ecdsa-with-SHA512'
    '1.3.101.112' = 'ED25519'; '1.3.101.113' = 'ED448'
}

# OpenSSL's names for the TLS 1.2 and older cipher suites .NET reports by their
# IANA names. TLS 1.3 suites have the same name in both.
$cipherNames = @{}
foreach ($kx in @(@('ECDHE_ECDSA', 'ECDHE-ECDSA-'), @('ECDHE_RSA', 'ECDHE-RSA-'), @('DHE_RSA', 'DHE-RSA-'), @('RSA', ''))) {
    $iana = "TLS_$($kx[0])_WITH_"
    $ossl = $kx[1]
    $cipherNames["${iana}AES_128_GCM_SHA256"] = "${ossl}AES128-GCM-SHA256"
    $cipherNames["${iana}AES_256_GCM_SHA384"] = "${ossl}AES256-GCM-SHA384"
    $cipherNames["${iana}AES_128_CBC_SHA"] = "${ossl}AES128-SHA"
    $cipherNames["${iana}AES_256_CBC_SHA"] = "${ossl}AES256-SHA"
    $cipherNames["${iana}AES_128_CBC_SHA256"] = "${ossl}AES128-SHA256"
    $cipherNames["${iana}3DES_EDE_CBC_SHA"] = "${ossl}DES-CBC3-SHA"
}
$cipherNames['TLS_ECDHE_ECDSA_WITH_AES_256_CBC_SHA384'] = 'ECDHE-ECDSA-AES256-SHA384'
$cipherNames['TLS_ECDHE_RSA_WITH_AES_256_CBC_SHA384'] = 'ECDHE-RSA-AES256-SHA384'
$cipherNames['TLS_DHE_RSA_WITH_AES_256_CBC_SHA256'] = 'DHE-RSA-AES256-SHA256'
$cipherNames['TLS_RSA_WITH_AES_256_CBC_SHA256'] = 'AES256-SHA256'
$cipherNames['TLS_ECDHE_ECDSA_WITH_CHACHA20_POLY1305_SHA256'] = 'ECDHE-ECDSA-CHACHA20-POLY1305'
$cipherNames['TLS_ECDHE_RSA_WITH_CHACHA20_POLY1305_SHA256'] = 'ECDHE-RSA-CHACHA20-POLY1305'
$cipherNames['TLS_DHE_RSA_WITH_CHACHA20_POLY1305_SHA256'] = 'DHE-RSA-CHACHA20-POLY1305'
$cipherNames['TLS_RSA_WITH_RC4_128_SHA'] = 'RC4-SHA'
$cipherNames['TLS_RSA_WITH_RC4_128_MD5'] = 'RC4-MD5'

# The curve name OpenSSL prints: the NIST name when there is one, else the OID's name.
$curveNames = @{
    '1.2.840.10045.3.1.1' = 'P-192'; '1.3.132.0.33' = 'P-224'; '1.2.840.10045.3.1.7' = 'P-256'
    '1.3.132.0.34' = 'P-384'; '1.3.132.0.35' = 'P-521'; '1.3.132.0.10' = 'secp256k1'
    '1.3.36.3.3.2.8.1.1.7' = 'brainpoolP256r1'; '1.3.36.3.3.2.8.1.1.11' = 'brainpoolP384r1'
    '1.3.36.3.3.2.8.1.1.13' = 'brainpoolP512r1'
}

# Reads the DER element at $pos: its tag, where its content starts and ends.
function Read-Der([byte[]]$bytes, [int]$pos) {
    $tag = [int]$bytes[$pos]
    $len = [int]$bytes[$pos + 1]
    $start = $pos + 2
    if ($len -band 0x80) {
        $count = $len -band 0x7f
        $len = 0
        for ($i = 0; $i -lt $count; $i++) { $len = ($len * 256) + $bytes[$start + $i] }
        $start += $count
    }
    [pscustomobject]@{ Tag = $tag; Header = $pos; Start = $start; End = $start + $len }
}

# The elements inside a constructed DER element.
function Get-DerChildren([byte[]]$bytes, $parent) {
    $children = New-Object System.Collections.Generic.List[object]
    $pos = $parent.Start
    while ($pos -lt $parent.End) {
        $child = Read-Der $bytes $pos
        $children.Add($child)
        $pos = $child.End
    }
    return , $children.ToArray()
}

# The bytes from $from up to (not including) $to.
function Get-Bytes([byte[]]$bytes, [int]$from, [int]$to) {
    $out = New-Object byte[] ($to - $from)
    if ($to -gt $from) { [Array]::Copy($bytes, $from, $out, 0, $to - $from) }
    return , $out
}

function ConvertTo-Hex([byte[]]$bytes) {
    -join ($bytes | ForEach-Object { $_.ToString('X2') })
}

# A DER object identifier's content as dotted numbers.
function ConvertFrom-DerOid([byte[]]$bytes) {
    $parts = New-Object System.Collections.Generic.List[string]
    [long]$value = 0
    foreach ($b in $bytes) {
        $value = ($value * 128) + ($b -band 0x7f)
        if (-not ($b -band 0x80)) {
            if ($parts.Count -eq 0) {
                [long]$first = [math]::Min([long][math]::Floor($value / 40), 2)
                $parts.Add("$first")
                $parts.Add("$($value - (40 * $first))")
            } else {
                $parts.Add("$value")
            }
            $value = 0
        }
    }
    $parts -join '.'
}

# A DER string's text, or $null when the element is not a string type.
function ConvertFrom-DerString([byte[]]$bytes, $el) {
    $content = Get-Bytes $bytes $el.Start $el.End
    switch ($el.Tag) {
        { $_ -in 0x0C, 0x12, 0x13, 0x16, 0x1A } { return [System.Text.Encoding]::UTF8.GetString($content) }
        0x14 { return [System.Text.Encoding]::GetEncoding(28591).GetString($content) }
        0x1E { return [System.Text.Encoding]::BigEndianUnicode.GetString($content) }
        0x1C { return (New-Object System.Text.UTF32Encoding($true, $false)).GetString($content) }
    }
    return $null
}

# Escapes a name value as OpenSSL's RFC2253 option does: special characters
# get a backslash, and control and non-ASCII bytes are written as \XX.
function Format-Rfc2253Value([string]$text) {
    $utf8 = [System.Text.Encoding]::UTF8.GetBytes($text)
    $out = New-Object System.Text.StringBuilder
    for ($i = 0; $i -lt $utf8.Length; $i++) {
        $b = $utf8[$i]
        $c = [char]$b
        if ($b -gt 0x7e -or $b -lt 0x20) { [void]$out.Append('\' + $b.ToString('X2')) }
        elseif (',+"\<>;'.Contains([string]$c)) { [void]$out.Append('\' + $c) }
        elseif ($i -eq 0 -and ($c -eq '#' -or $c -eq ' ')) { [void]$out.Append('\' + $c) }
        elseif ($i -eq $utf8.Length - 1 -and $c -eq ' ') { [void]$out.Append('\' + $c) }
        else { [void]$out.Append($c) }
    }
    $out.ToString()
}

# A certificate name's attributes in DER order: set index, OpenSSL name, value element.
function Get-NameAttributes([byte[]]$bytes) {
    $list = New-Object System.Collections.Generic.List[object]
    $set = 0
    foreach ($rdn in (Get-DerChildren $bytes (Read-Der $bytes 0))) {
        foreach ($ava in (Get-DerChildren $bytes $rdn)) {
            $parts = Get-DerChildren $bytes $ava
            $oid = ConvertFrom-DerOid (Get-Bytes $bytes $parts[0].Start $parts[0].End)
            $name = $nameAttributes[$oid]
            $list.Add([pscustomobject]@{ Set = $set; Oid = $oid; Name = $name; Value = $parts[1] })
        }
        $set++
    }
    return , $list.ToArray()
}

# A certificate name as `openssl x509 -nameopt RFC2253` prints it.
function Format-Rfc2253Name([byte[]]$bytes) {
    $attributes = Get-NameAttributes $bytes
    [array]::Reverse($attributes)
    $out = ''
    $lastSet = -1
    foreach ($a in $attributes) {
        if ($out) { if ($a.Set -eq $lastSet) { $out += '+' } else { $out += ',' } }
        $lastSet = $a.Set
        $text = $null
        if ($a.Name) { $text = ConvertFrom-DerString $bytes $a.Value }
        if ($null -ne $text) { $out += "$($a.Name)=$(Format-Rfc2253Value $text)" }
        else {
            $label = $a.Name; if (-not $label) { $label = $a.Oid }
            $out += "$label=#$(ConvertTo-Hex (Get-Bytes $bytes $a.Value.Header $a.Value.End))"
        }
    }
    $out
}

# A certificate name as OpenSSL's one line form prints it, for DirName SANs.
function Format-OnelineName([byte[]]$bytes) {
    $out = ''
    foreach ($a in (Get-NameAttributes $bytes)) {
        $label = $a.Name; if (-not $label) { $label = $a.Oid }
        $out += "/$label=$(ConvertFrom-DerString $bytes $a.Value)"
    }
    $out
}

# The subjectAltName extension as `openssl x509 -ext subjectAltName` prints it.
function Format-Sans([byte[]]$bytes) {
    $names = New-Object System.Collections.Generic.List[string]
    foreach ($gn in (Get-DerChildren $bytes (Read-Der $bytes 0))) {
        $content = Get-Bytes $bytes $gn.Start $gn.End
        $ascii = [System.Text.Encoding]::ASCII.GetString($content)
        switch ($gn.Tag) {
            0x81 { $names.Add("email:$ascii") }
            0x82 { $names.Add("DNS:$ascii") }
            0x86 { $names.Add("URI:$ascii") }
            0x87 {
                if ($content.Length -eq 4) { $names.Add("IP Address:$($content -join '.')") }
                elseif ($content.Length -eq 16) {
                    $groups = for ($i = 0; $i -lt 16; $i += 2) { (($content[$i] * 256) + $content[$i + 1]).ToString('X') }
                    $names.Add("IP Address:$($groups -join ':')")
                } else { $names.Add('IP Address:<invalid>') }
            }
            0x88 {
                $oid = ConvertFrom-DerOid $content
                $names.Add("Registered ID:$oid")
            }
            0xA0 { $names.Add('othername:<unsupported>') }
            0xA3 { $names.Add('X400Name:<unsupported>') }
            0xA4 {
                $inner = Read-Der $bytes $gn.Start
                $names.Add("DirName:$(Format-OnelineName (Get-Bytes $bytes $inner.Header $inner.End))")
            }
            0xA5 { $names.Add('EdiPartyName:<unsupported>') }
        }
    }
    $names -join ', '
}

function New-Row($t, $port) {
    [pscustomobject][ordered]@{
        'System or endpoint'            = "$($t.system)".Trim()
        'Host'                          = "$($t.host)".Trim()
        'Port'                          = $port
        'Owner'                         = "$($t.owner)".Trim()
        'Vendor'                        = "$($t.vendor)".Trim()
        'Vendor-run (Y/N)'              = "$($t.vendor_run)".Trim()
        'What it protects'              = "$($t.protects)".Trim()
        'Protocol / TLS version'        = ''
        'Cipher suite'                  = ''
        'Key exchange group'            = ''
        'PQ hybrid key exchange'        = ''
        'Cert key type'                 = ''
        'Cert key size (bits)'          = ''
        'Cert signature algorithm'      = ''
        'Cert issuer'                   = ''
        'Cert subject'                  = ''
        'Cert SANs'                     = ''
        'Cert expiry (UTC)'             = ''
        'Days to expiry'                = ''
        'Cert chain trusted'            = ''
        'Data secrecy lifetime (years)' = ''
        'Who can change it'             = ''
        'Priority'                      = ''
        'Notes'                         = ''
        'Scan date'                     = $scanDate
        'Scan tool'                     = $tool
        'Scan error'                    = ''
    }
}

$results = New-Object System.Collections.Generic.List[object]
$n = 0

foreach ($t in $targets) {
    $targetHost = "$($t.host)".Trim()
    if (-not $targetHost) { continue }
    $port = 443
    if ("$($t.port)".Trim()) { $port = [int]"$($t.port)".Trim() }
    $n++
    Write-Host "[$n] ${targetHost}:$port"
    $row = New-Row $t $port

    if ("$($t.starttls)".Trim() -or ($starttlsPorts -contains $port)) {
        $row.'Scan error' = 'STARTTLS port, skipped. Use tls-inventory.sh for this one.'
        $results.Add($row); continue
    }

    $tcp = $null; $ssl = $null
    try {
        $tcp = New-Object System.Net.Sockets.TcpClient
        $iar = $tcp.BeginConnect($targetHost, $port, $null, $null)
        if (-not $iar.AsyncWaitHandle.WaitOne($TimeoutSeconds * 1000)) {
            throw "Connect timed out after $TimeoutSeconds s"
        }
        $tcp.EndConnect($iar)
        $tcp.ReceiveTimeout = $TimeoutSeconds * 1000
        $tcp.SendTimeout = $TimeoutSeconds * 1000

        [TlsInventoryCallback]::LastErrors = [System.Net.Security.SslPolicyErrors]::None
        [TlsInventoryCallback]::LastChainStatus = ''
        $ssl = New-Object System.Net.Security.SslStream -ArgumentList $tcp.GetStream(), $false, ([TlsInventoryCallback]::Callback)
        # SslProtocols None = let Windows pick, same as a normal client would.
        $ssl.AuthenticateAsClient($targetHost, $null, [System.Security.Authentication.SslProtocols]::None, $false)

        $proto = "$($ssl.SslProtocol)"
        $row.'Protocol / TLS version' = switch ($proto) {
            'Tls'   { 'TLSv1.0' } 'Tls11' { 'TLSv1.1' } 'Tls12' { 'TLSv1.2' } 'Tls13' { 'TLSv1.3' }
            default { $proto }
        }

        $cipher = $null
        if ($ssl.PSObject.Properties.Name -contains 'NegotiatedCipherSuite') {
            try { $cipher = "$($ssl.NegotiatedCipherSuite)" } catch { $cipher = $null }
        }
        if (-not $cipher) {
            # Windows PowerShell 5.1 (.NET Framework) only exposes the parts.
            $kx = "$($ssl.KeyExchangeAlgorithm)"
            if ($kx -eq '44550') { $kx = 'ECDHE' }
            $cipher = "{0} / {1}-{2} / {3}" -f $kx, $ssl.CipherAlgorithm, $ssl.CipherStrength, $ssl.HashAlgorithm
        }
        $row.'Cipher suite' = $cipher
        if ($cipherNames.ContainsKey($cipher)) { $row.'Cipher suite' = $cipherNames[$cipher] }

        if ($proto -eq 'Tls13') { $row.'Key exchange group' = '(EC)DHE, group not reported by .NET' }
        elseif ($cipher -match 'ECDHE') { $row.'Key exchange group' = 'ECDHE, curve not reported by .NET' }
        elseif ($cipher -match 'DHE') { $row.'Key exchange group' = 'DHE, size not reported by .NET' }
        elseif ($cipher -match 'RSA') { $row.'Key exchange group' = 'RSA key transport (no forward secrecy)' }
        else { $row.'Key exchange group' = 'Not reported by .NET' }

        if ($proto -ne 'Tls13') { $row.'PQ hybrid key exchange' = "No (server negotiated $($row.'Protocol / TLS version'); ML-KEM needs TLS 1.3)" }
        else { $row.'PQ hybrid key exchange' = 'Not tested (use tls-inventory.sh with OpenSSL 3.5+)' }

        if ($ssl.RemoteCertificate) {
            $cert = New-Object System.Security.Cryptography.X509Certificates.X509Certificate2 -ArgumentList $ssl.RemoteCertificate
            $oid = $cert.PublicKey.Oid.Value
            $keyType = $cert.PublicKey.Oid.FriendlyName
            if (-not $keyType) { $keyType = $oid }
            $keySize = ''
            try {
                switch ($oid) {
                    '1.2.840.113549.1.1.1' {
                        $keyType = 'RSA'
                        $keySize = [System.Security.Cryptography.X509Certificates.RSACertificateExtensions]::GetRSAPublicKey($cert).KeySize
                    }
                    '1.2.840.113549.1.1.10' {
                        $keyType = 'RSA-PSS'
                        $keySize = [System.Security.Cryptography.X509Certificates.RSACertificateExtensions]::GetRSAPublicKey($cert).KeySize
                    }
                    '1.2.840.10045.2.1' {
                        $keyType = 'ECDSA'
                        $params = $cert.PublicKey.EncodedParameters.RawData
                        if ($params -and $params[0] -eq 0x06) {
                            $curveOid = ConvertFrom-DerOid (Get-Bytes $params 2 $params.Length)
                            $curve = $curveNames[$curveOid]
                            if (-not $curve) { $curve = $curveOid }
                            $keyType = "ECDSA $curve"
                        }
                        $keySize = [System.Security.Cryptography.X509Certificates.ECDsaCertificateExtensions]::GetECDsaPublicKey($cert).KeySize
                    }
                    '1.3.101.112' { $keyType = 'ED25519' }
                    '1.3.101.113' { $keyType = 'ED448' }
                }
            } catch { }
            $row.'Cert key type' = $keyType
            $row.'Cert key size (bits)' = $keySize
            $sigOid = $cert.SignatureAlgorithm.Value
            $sigName = $signatureNames[$sigOid]
            if (-not $sigName) { $sigName = $cert.SignatureAlgorithm.FriendlyName }
            if (-not $sigName) { $sigName = $sigOid }
            $row.'Cert signature algorithm' = $sigName
            try {
                $row.'Cert issuer' = Format-Rfc2253Name $cert.IssuerName.RawData
                $row.'Cert subject' = Format-Rfc2253Name $cert.SubjectName.RawData
            } catch {
                $row.'Cert issuer' = $cert.Issuer
                $row.'Cert subject' = $cert.Subject
            }
            $san = $cert.Extensions | Where-Object { $_.Oid.Value -eq '2.5.29.17' } | Select-Object -First 1
            if ($san) {
                try { $row.'Cert SANs' = Format-Sans $san.RawData } catch { $row.'Cert SANs' = $san.Format($false) }
            }
            $notAfter = $cert.NotAfter.ToUniversalTime()
            $row.'Cert expiry (UTC)' = $notAfter.ToString('yyyy-MM-dd')
            $row.'Days to expiry' = [int][math]::Floor(($notAfter - [DateTime]::UtcNow).TotalDays)

            $errs = [TlsInventoryCallback]::LastErrors
            if ($errs -eq [System.Net.Security.SslPolicyErrors]::None) { $row.'Cert chain trusted' = 'Yes' }
            else {
                $detail = [TlsInventoryCallback]::LastChainStatus
                $row.'Cert chain trusted' = ("No: $errs $detail").Trim()
            }
        } else {
            $row.'Scan error' = 'Handshake worked but no certificate was returned'
        }
    } catch {
        $msg = Get-InnerMessage $_
        if ($msg -match 'handshake|SSPI|authentication|algorithm') {
            $msg += ' (may be TLS 1.0/1.1 only or weak crypto that Windows refuses; try tls-inventory.sh)'
        }
        $row.'Scan error' = $msg
    } finally {
        if ($ssl) { $ssl.Dispose() }
        if ($tcp) { $tcp.Close() }
    }
    $results.Add($row)
}

$results | Export-Csv -LiteralPath $OutFile -NoTypeInformation -Encoding UTF8
Write-Host "Done. $n target(s) written to $OutFile"

# ---- Optional upload --------------------------------------------------------
if ($TrackerUrl) {
    if ($TrackerUrl -notmatch '^(https://|http://localhost|http://127\.0\.0\.1)') {
        Write-Warning "Upload skipped: TrackerUrl must start with https://. CSV is still at $OutFile"
        exit 2
    }
    if (-not $TrackerToken) { $TrackerToken = $env:TRACKER_TOKEN }
    if (-not $TrackerToken) {
        $secure = Read-Host -AsSecureString 'Tracker API token'
        $TrackerToken = [System.Net.NetworkCredential]::new('', $secure).Password
    }
    # Windows PowerShell 5.1 may default to old TLS for outbound web calls.
    [System.Net.ServicePointManager]::SecurityProtocol = [System.Net.ServicePointManager]::SecurityProtocol -bor [System.Net.SecurityProtocolType]::Tls12
    $body = ConvertTo-Json -InputObject $results.ToArray() -Depth 3
    # Server text can echo uploaded values, so control characters never reach the console.
    function Remove-ControlChars($value) { return [regex]::Replace([string]$value, '\p{C}', '') }
    try {
        Write-Host "Uploading $($results.Count) row(s) to $TrackerUrl"
        $answer = Invoke-RestMethod -Uri $TrackerUrl -Method Post -ContentType 'application/json; charset=utf-8' `
            -Headers @{ Authorization = "Bearer $TrackerToken" } `
            -Body ([System.Text.Encoding]::UTF8.GetBytes($body)) -TimeoutSec 60
    } catch {
        $failure = $_
        Write-Warning "Upload failed: $(Get-InnerMessage $failure). CSV is still at $OutFile"
        # A 422 names each rejected row in its errors, keyed rows.<n>; an answer that will not parse prints nothing.
        try {
            if ($failure.Exception.Response -and [int]$failure.Exception.Response.StatusCode -eq 422 -and $failure.ErrorDetails.Message) {
                $rowErrors = (ConvertFrom-Json $failure.ErrorDetails.Message).errors
                if ($rowErrors) {
                    foreach ($prop in $rowErrors.PSObject.Properties) {
                        if ($prop.Name -like 'rows.*') {
                            foreach ($reason in @($prop.Value)) {
                                Write-Host ('Rejected row {0}: {1}' -f (Remove-ControlChars $prop.Name.Substring(5)), (Remove-ControlChars $reason))
                            }
                        }
                    }
                }
            }
        } catch {
        }
        exit 3
    }
    Write-Host 'Upload OK'
    # The tracker's counts and rejected rows; an answer that will not parse is left unprinted, the upload still succeeded.
    try {
        if ($answer -and $answer.counts) {
            $c = $answer.counts
            Write-Host ('{0} new, {1} changed, {2} unchanged, {3} unreachable, {4} rejected' -f `
                [int]$c.new, [int]$c.changed, [int]$c.unchanged, [int]$c.unreachable, [int]$c.rejected)
            foreach ($r in @($answer.rejected)) {
                if ($r) {
                    Write-Host ('Rejected row {0}: {1}' -f (Remove-ControlChars $r.row), (Remove-ControlChars $r.reason))
                }
            }
        }
    } catch {
    }
}
