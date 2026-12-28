@use(App\Support\Import\ImportOutcome)
@use(App\Support\ItemValues)
@use(Illuminate\Support\Str)

<div class="px-4 sm:px-6 lg:px-8 py-8 w-full max-w-5xl mx-auto"
    x-on:focus-element.window="$nextTick(() => document.querySelector($event.detail.selector)?.focus())">
    <a href="{{ route('items') }}" class="inline-flex items-center min-h-11 text-sm font-medium text-brand-600 dark:text-brand-400 hover:underline focus-visible:outline-2 focus-visible:outline-brand-500 rounded-md">Items</a>
    <div class="flex min-w-0 items-center gap-1 mb-6">
        <h1 class="text-2xl md:text-3xl font-bold text-gray-900 dark:text-gray-50 min-w-0">Import items</h1>
        <x-help-button />
    </div>

    <x-help-panel name="import" />

    @if ($refusal)
        <p id="import-refusal" tabindex="-1" role="alert" class="mb-4 rounded-lg bg-red-500/10 px-3 py-2 text-sm text-red-600 dark:text-red-400 focus:outline-2 focus:outline-red-500">{{ $refusal }}</p>
    @endif

    @if ($preview === null)
        <form wire:submit="preview" class="bg-white dark:bg-gray-800 rounded-xl shadow-sm px-4 sm:px-6 py-5 space-y-4" novalidate>
            <p class="text-sm">A CSV from the scan script or the workbook's Findings sheet saved as CSV UTF-8, up to 5 MB and 5,000 rows. Nothing changes until you commit.</p>
            <div>
                <label for="import-file" class="block text-sm font-medium text-gray-700 dark:text-gray-200 mb-1">CSV file</label>
                <input id="import-file" type="file" accept=".csv,text/csv" wire:model="file" @error('file') aria-invalid="true" aria-describedby="import-file-error" @enderror class="block w-full min-h-11 text-sm text-gray-900 dark:text-gray-100 file:mr-3 file:min-h-11 file:rounded-lg file:border-0 file:bg-gray-100 dark:file:bg-gray-700 file:px-4 file:text-sm file:font-semibold">
                @error('file')
                    <p id="import-file-error" class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
                @enderror
            </div>
            <div class="flex justify-end">
                <button type="submit" wire:loading.attr="disabled" class="w-full sm:w-auto min-h-11 rounded-lg bg-brand-600 hover:bg-brand-700 px-4 text-sm font-semibold text-white focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-500">Preview</button>
            </div>
        </form>

        <section aria-labelledby="import-downloads" class="mt-6 bg-white dark:bg-gray-800 rounded-xl shadow-sm px-4 sm:px-6 py-5">
            <h2 id="import-downloads" class="text-lg font-semibold text-gray-900 dark:text-gray-50">Scan scripts and workbook</h2>
            <p class="mt-1 text-sm">The versions that match this release of the tracker.</p>
            <ul class="mt-3 space-y-1 text-sm">
                @foreach ($downloads as $download)
                    <li wire:key="download-{{ $loop->index }}">
                        <a href="{{ route('items.import.download', $download) }}" download class="inline-flex items-center min-h-11 font-medium text-brand-600 dark:text-brand-400 hover:underline focus-visible:outline-2 focus-visible:outline-brand-500 rounded-md [overflow-wrap:anywhere]">{{ \App\Queries\Inventory\FindScanDownload::downloadName($download) }}</a>
                    </li>
                @endforeach
            </ul>
            <div x-data="{ help: false }">
                <button type="button" x-on:click="help = true" aria-haspopup="dialog" class="inline-flex items-center min-h-11 text-sm font-medium text-brand-600 dark:text-brand-400 hover:underline focus-visible:outline-2 focus-visible:outline-brand-500 rounded-md">Help: how to scan</button>
                <x-drawer title="How to scan" open="help" class="sm:!max-w-xl text-sm">
                <p class="mt-0">The scripts only connect to the hosts you list. They read each TLS handshake and certificate and change nothing.</p>

                <h3 class="mt-5 font-semibold text-gray-900 dark:text-gray-50">1. List your hosts</h3>
                <p class="mt-1">Make a file named <code class="font-mono">targets.csv</code> beside the script, one host per line. Only the host is required, the port is 443 when blank, and fields cannot hold commas.</p>
                <pre tabindex="0" aria-label="Example targets.csv" class="mt-2 overflow-x-auto rounded-lg bg-gray-100 dark:bg-gray-900 px-3 py-2 font-mono text-xs text-gray-900 dark:text-gray-100">host,port,system,owner,vendor,protects,vendor_run,starttls
www.example.org,443,Public website,Marketing,,Public site,N,
mail.example.org,587,Mail relay,IT,,Outbound mail,N,smtp</pre>
                <p class="mt-3">Or find the TLS ports on your subnets with nmap (Linux or WSL: <code class="font-mono">sudo apt install nmap</code>). Tell your security people first, a port scan can set off alerts. Change the subnet to yours.</p>
                <pre tabindex="0" aria-label="Port scan commands" class="mt-2 overflow-x-auto rounded-lg bg-gray-100 dark:bg-gray-900 px-3 py-2 font-mono text-xs text-gray-900 dark:text-gray-100">@verbatim
echo 'host,port' > targets.csv
nmap -Pn -T3 --open -p 21,25,110,143,389,443,465,587,636,993,995,3269,3306,5432,5671,6443,8006,8443,9443 \
  10.10.20.0/24 -oG - |
awk '/Ports: /{name=$3; gsub(/[()]/,"",name); host=(name=="")?$2:name; sub(/.*Ports: /,""); n=split($0,a,", ")
  for(i=1;i<=n;i++){split(a[i],p,"/"); if(p[2]=="open") print host "," p[1]}}' >> targets.csv
wc -l targets.csv@endverbatim</pre>
                <p class="mt-3">For several subnets, put one per line in <code class="font-mono">subnets.txt</code> and use <code class="font-mono">-iL subnets.txt</code> in place of the subnet. A port scan does not find vendor or cloud addresses: add those lines yourself.</p>

                <h3 class="mt-5 font-semibold text-gray-900 dark:text-gray-50">Public websites and domain names</h3>
                <p class="mt-1">Public sites are scanned the same way: list each name, such as <code class="font-mono">example.org</code> and <code class="font-mono">www.example.org</code>. List names, not IP addresses, so each site answers with its own certificate.</p>
                <p class="mt-3">The fullest list of your names is the DNS zone at whoever hosts your DNS: take every A, AAAA and CNAME record. To catch forgotten ones, ask the public certificate logs (Linux or WSL; change the domain to yours). It sends your domain name to crt.sh, which is often slow or busy: if the command ends in a JSON error, run it again.</p>
                <pre tabindex="0" aria-label="Command to list names from certificate logs" class="mt-2 overflow-x-auto rounded-lg bg-gray-100 dark:bg-gray-900 px-3 py-2 font-mono text-xs text-gray-900 dark:text-gray-100">@verbatim
D=example.org
curl -s "https://crt.sh/?q=%25.$D&output=json" | python3 -c '
import json, sys
d = sys.argv[1]
names = {n for r in json.load(sys.stdin) for n in r["name_value"].split()}
print("\n".join(sorted(n + ",443" for n in names if (n == d or n.endswith("." + d)) and "*" not in n and "@" not in n)))
' "$D" >> targets.csv@endverbatim</pre>
                <p class="mt-3">Mail servers are named in the MX records (<code class="font-mono">dig +short MX example.org</code>). Add each as <code class="font-mono">mail.example.org,25</code>. Many home and office networks block outbound port 25, which shows as a scan error.</p>
                <p class="mt-3">Run the scan from outside your network too if your internal DNS gives these names different addresses. Names that no longer exist show a scan error: dismiss them.</p>

                <h3 class="mt-5 font-semibold text-gray-900 dark:text-gray-50">Sites hosted by someone else</h3>
                <p class="mt-1">A scan of your own site at a host such as DreamHost only opens the connection a browser would, so scan it with the rest. Do not port scan a host's servers: list your site names only.</p>
                <p class="mt-3">Say who runs it in <code class="font-mono">targets.csv</code>, with <code class="font-mono">vendor</code> and <code class="font-mono">vendor_run</code> set to Y:</p>
                <pre tabindex="0" aria-label="Example hosted site lines" class="mt-2 overflow-x-auto rounded-lg bg-gray-100 dark:bg-gray-900 px-3 py-2 font-mono text-xs text-gray-900 dark:text-gray-100">host,port,system,owner,vendor,protects,vendor_run,starttls
www.example.org,443,Public website,Marketing,DreamHost,Public site,Y,</pre>
                <p class="mt-3">Accepting it creates the vendor, marked to be checked. If PQ hybrid is not Yes, you usually cannot change it yourself: add a questionnaire round on the vendor asking when they will offer hybrid post-quantum key exchange (X25519MLKEM768), and set the item to Waiting on vendor. A site behind a CDN such as Cloudflare shows the CDN's settings, so the CDN is the vendor to ask.</p>

                <h3 class="mt-5 font-semibold text-gray-900 dark:text-gray-50">2. Scan and send the results here</h3>
                <p class="mt-1">You need a scan token. An Admin makes one under Scan tokens, and it is shown once.</p>
                <p class="mt-3"><strong>Linux or WSL, pasting the token.</strong> The cursor waits and shows nothing: paste, then press Enter. Testing for post-quantum key exchange needs OpenSSL 3.5 or later.</p>
                <pre tabindex="0" aria-label="Linux commands with a pasted token" class="mt-2 overflow-x-auto rounded-lg bg-gray-100 dark:bg-gray-900 px-3 py-2 font-mono text-xs text-gray-900 dark:text-gray-100">chmod +x tls-inventory.sh
export TRACKER_URL={{ url('/api/findings') }}
read -rs TRACKER_TOKEN; export TRACKER_TOKEN
./tls-inventory.sh targets.csv
unset TRACKER_TOKEN</pre>
                <p class="mt-3"><strong>Linux or WSL, token from a file.</strong> Save it once, readable only by you:</p>
                <pre tabindex="0" aria-label="Linux command to save the token" class="mt-2 overflow-x-auto rounded-lg bg-gray-100 dark:bg-gray-900 px-3 py-2 font-mono text-xs text-gray-900 dark:text-gray-100">read -rs -p 'Scan token: ' t; echo
(umask 077; printf '%s\n' "$t" > ~/.pqc-scan-token); unset t</pre>
                <p class="mt-3">Then each scan reads it:</p>
                <pre tabindex="0" aria-label="Linux commands with a token file" class="mt-2 overflow-x-auto rounded-lg bg-gray-100 dark:bg-gray-900 px-3 py-2 font-mono text-xs text-gray-900 dark:text-gray-100">TRACKER_URL={{ url('/api/findings') }} \
TRACKER_TOKEN="$(cat ~/.pqc-scan-token)" \
./tls-inventory.sh targets.csv</pre>
                <p class="mt-3"><strong>Windows PowerShell, pasting the token.</strong> The script asks for it.</p>
                <pre tabindex="0" aria-label="PowerShell commands with a pasted token" class="mt-2 overflow-x-auto rounded-lg bg-gray-100 dark:bg-gray-900 px-3 py-2 font-mono text-xs text-gray-900 dark:text-gray-100">Unblock-File .\tls-inventory.ps1
.\tls-inventory.ps1 .\targets.csv -TrackerUrl {{ url('/api/findings') }}</pre>
                <p class="mt-3"><strong>Windows PowerShell, token from a file.</strong> Paste the token into the file Notepad opens and save it. Then:</p>
                <pre tabindex="0" aria-label="PowerShell commands with a token file" class="mt-2 overflow-x-auto rounded-lg bg-gray-100 dark:bg-gray-900 px-3 py-2 font-mono text-xs text-gray-900 dark:text-gray-100">notepad $HOME\.pqc-scan-token
$env:TRACKER_TOKEN = (Get-Content $HOME\.pqc-scan-token -Raw).Trim()
.\tls-inventory.ps1 .\targets.csv -TrackerUrl {{ url('/api/findings') }}
Remove-Item Env:TRACKER_TOKEN</pre>
                <p class="mt-3">The PowerShell script skips mail, LDAP, FTP and database ports and cannot test post-quantum key exchange. Use the Linux one for those.</p>

                <h3 class="mt-5 font-semibold text-gray-900 dark:text-gray-50">3. Other ways to run it</h3>
                <p class="mt-1">Write a file without sending anything, then import it on this page:</p>
                <pre tabindex="0" aria-label="Commands that only write a CSV" class="mt-2 overflow-x-auto rounded-lg bg-gray-100 dark:bg-gray-900 px-3 py-2 font-mono text-xs text-gray-900 dark:text-gray-100">./tls-inventory.sh targets.csv results.csv
.\tls-inventory.ps1 .\targets.csv .\results.csv</pre>
                <p class="mt-3">Give slow servers longer than the usual 10 seconds:</p>
                <pre tabindex="0" aria-label="Commands with a longer timeout" class="mt-2 overflow-x-auto rounded-lg bg-gray-100 dark:bg-gray-900 px-3 py-2 font-mono text-xs text-gray-900 dark:text-gray-100">TIMEOUT=20 ./tls-inventory.sh targets.csv
.\tls-inventory.ps1 .\targets.csv -TimeoutSeconds 20</pre>

                <h3 class="mt-5 font-semibold text-gray-900 dark:text-gray-50">4. Review the results</h3>
                <p class="mt-1">Uploaded results wait in the Review queue until someone accepts them. Ports with no TLS show a scan error, which you can dismiss together.</p>
                </x-drawer>
            </div>
        </section>

    @else
        <section aria-labelledby="import-summary" class="bg-white dark:bg-gray-800 rounded-xl shadow-sm px-4 sm:px-6 py-5 mb-6">
            <h2 id="import-summary" tabindex="-1" class="focus:outline-2 focus:outline-brand-500 rounded-md text-lg font-semibold text-gray-900 dark:text-gray-50 break-words">{{ $fileName }}</h2>
            <p class="mt-1 text-sm">
                {{ $preview->count(ImportOutcome::New) }} new, {{ $preview->count(ImportOutcome::Update) }} updated, {{ $preview->count(ImportOutcome::Skip) }} skipped. Nothing is written until you commit.
            </p>
            @if ($preview->unknownColumns !== [])
                <p class="mt-2 text-sm">Unknown columns, ignored: {{ implode(', ', $preview->unknownColumns) }}</p>
            @endif
            @if ($preview->ignoredColumns !== [])
                <p class="mt-2 text-sm">Not imported: {{ implode(', ', $preview->ignoredColumns) }}</p>
            @endif
            @if ($preview->newVendors !== [])
                <div class="mt-4">
                    <h3 class="text-sm font-semibold text-gray-900 dark:text-gray-50">{{ count($preview->newVendors) }} new {{ Str::plural('vendor', count($preview->newVendors)) }}, created as typed and flagged Check this vendor</h3>
                    <ul class="mt-1 list-disc pl-5 text-sm">
                        @foreach ($preview->newVendors as $vendor)
                            <li wire:key="new-vendor-{{ $loop->index }}" class="[overflow-wrap:anywhere]">{{ $vendor }}</li>
                        @endforeach
                    </ul>
                    <label for="import-create-vendors" class="mt-3 flex items-center gap-2 min-h-11 text-sm font-medium text-gray-700 dark:text-gray-200">
                        <input id="import-create-vendors" type="checkbox" wire:model="createVendors" class="size-5 rounded border-gray-300 dark:border-gray-600 text-brand-600 focus-visible:outline-2 focus-visible:outline-brand-500">
                        Create {{ count($preview->newVendors) === 1 ? 'this vendor' : 'these '.count($preview->newVendors).' vendors' }}
                    </label>
                </div>
            @endif
            <div class="mt-4 flex flex-col sm:flex-row-reverse gap-3">
                <button type="button" wire:click="commitImport" wire:loading.attr="disabled" class="w-full sm:w-auto min-h-11 rounded-lg bg-brand-600 hover:bg-brand-700 px-4 text-sm font-semibold text-white focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-500">Commit import</button>
                <button type="button" wire:click="cancel" class="w-full sm:w-auto min-h-11 rounded-lg border border-gray-300 dark:border-gray-600 px-4 text-sm font-semibold text-gray-700 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-gray-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-500">Cancel</button>
            </div>
        </section>

        <ol class="space-y-3">
            @foreach ($preview->rows as $row)
                <li wire:key="import-row-{{ $row->row }}" class="bg-white dark:bg-gray-800 rounded-xl shadow-sm px-4 py-3 text-sm">
                    <p class="flex flex-wrap items-baseline gap-x-2">
                        <span class="text-gray-500 dark:text-gray-400">Row {{ $row->row }}</span>
                        <span @class([
                            'rounded-full px-2 text-xs font-semibold',
                            'bg-brand-50 text-brand-800 dark:bg-brand-900/40 dark:text-brand-100' => $row->outcome === ImportOutcome::New,
                            'bg-amber-500/10 text-amber-700 dark:text-amber-300' => $row->outcome === ImportOutcome::Update,
                            'bg-gray-100 text-gray-700 dark:bg-gray-700 dark:text-gray-200' => $row->outcome === ImportOutcome::Skip,
                        ])>{{ $row->outcome->label() }}</span>
                        <span class="font-medium text-gray-900 dark:text-gray-100 [overflow-wrap:anywhere]">{{ $row->label }}</span>
                    </p>
                    @if ($row->retiredMatch)
                        <p class="mt-1">This matches a retired item, so the import creates a new one.</p>
                    @endif
                    @if ($row->reason)
                        <p class="mt-1">{{ $row->reason }}</p>
                    @endif
                    @if ($row->changes !== [])
                        <dl class="mt-2 grid sm:grid-cols-[auto_1fr] gap-x-3 gap-y-1">
                            @foreach ($row->changes as $field => [$before, $after])
                                <dt class="font-medium text-gray-700 dark:text-gray-200">{{ ItemValues::label($field) }}</dt>
                                <dd class="[overflow-wrap:anywhere]">
                                    @if ($row->outcome === ImportOutcome::Update)
                                        {{ ItemValues::format($field, $before) ?: '(blank)' }} to
                                    @endif
                                    {{ ItemValues::format($field, $after) }}
                                </dd>
                            @endforeach
                        </dl>
                    @endif
                    @foreach ($row->flags as $flag)
                        <p class="mt-1 text-amber-700 dark:text-amber-300 [overflow-wrap:anywhere]">{{ $flag }}</p>
                    @endforeach
                </li>
            @endforeach
        </ol>
    @endif
</div>
