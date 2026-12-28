@use(App\Enums\Role)
@use(App\Support\Organization)

<h3>What this is</h3>
<p>PQC Tracker is {{ Organization::name() === null ? 'our' : Organization::name()."'s" }} list of the places where we rely on encryption, and of the work to get each one ready for quantum computers.</p>

<h3>Why it matters</h3>
<p>PQC stands for post-quantum cryptography: encryption designed to hold up against quantum computers. A large enough quantum computer could break much of the encryption used today. Nobody knows when one will exist.</p>
<p>The risk starts earlier. Someone can record encrypted traffic now and read it years later. Much of the data we hold stays sensitive for a long time, and many of our systems are run by vendors who have to make the change themselves. Finding all of it and fixing it takes years.</p>

<h3>The goal</h3>
<p>Know every system that uses encryption, decide what matters most, get each one fixed by us or by its vendor, and be able to show the progress.</p>

<h3>How it works</h3>
<ol>
<li><strong>Scan.</strong> A script connects to the servers we list and records how each one encrypts. It changes nothing on them.</li>
<li><strong>Review.</strong> Results that differ from what we already have wait in the Review queue. An Editor or Admin accepts or dismisses them.</li>
<li><strong>Items.</strong> What is accepted becomes the inventory. People add the owner, vendor, priority, status and target date. Entries can also be typed in or imported from a spreadsheet.</li>
<li><strong>Vendors.</strong> We send vendors a questionnaire about their post-quantum plans and track each round and reply here.</li>
<li><strong>Stakeholders.</strong> People assigned to an item or vendor are kept informed by email. They do not need a login.</li>
<li><strong>Published view.</strong> An Admin publishes selected items to a read only page that shows only the fields an Admin allows.</li>
<li><strong>Email.</strong> Daily alerts warn about expiring certificates, target dates and questionnaires. A monthly digest tells each stakeholder what changed.</li>
</ol>

<h3>Words you will see</h3>
<ul>
<li><strong>Item:</strong> one certificate or one use of encryption, usually one server name and port.</li>
<li><strong>Host and port:</strong> the server's network name, and the numbered door on it that was checked. 443 is the usual one for websites.</li>
<li><strong>TLS:</strong> the standard that encrypts connections, such as the padlock on a website.</li>
<li><strong>Certificate:</strong> the file a server uses to prove who it is. It expires and must be renewed.</li>
<li><strong>Key exchange:</strong> how two computers agree on a secret key before they talk.</li>
<li><strong>PQ hybrid key exchange:</strong> a key exchange that combines today's method with a post-quantum one, so both would have to be broken. Yes is what we want.</li>
<li><strong>Finding:</strong> one scan result waiting for someone to review it.</li>
<li><strong>Vendor-run:</strong> a vendor operates the system, so the change usually depends on them.</li>
<li><strong>Data secrecy lifetime:</strong> how many years the data must stay private.</li>
<li><strong>Priority:</strong> how urgently an item needs work: Critical, High, Medium or Low. Unset means nobody has judged it yet.</li>
<li><strong>Remediation status:</strong> where the fix stands: Not started, Planned, In progress, Waiting on vendor, Done, or Risk accepted (we chose not to fix it, and the notes say why).</li>
<li><strong>Target date:</strong> when the fix should be finished. Past it, the item counts as overdue unless it is Done or Risk accepted.</li>
<li><strong>Questionnaire round:</strong> one request to a vendor and its answer.</li>
<li><strong>Stakeholder:</strong> a person who gets email about an item or vendor.</li>
<li><strong>Published:</strong> shown in the Published view.</li>
<li><strong>Retired:</strong> no longer in use. It is kept for the record and can be restored.</li>
</ul>

<h3>What you can do</h3>
@switch(auth()->user()->role)
@case(Role::Admin)
<p>Your role is <strong>Admin</strong>. You can do everything: edit items and vendors, review findings, publish items, and choose what the Published view shows. You also manage <a href="{{ route('users') }}">Users</a>, <a href="{{ route('scan-tokens') }}">Scan tokens</a> and <a href="{{ route('settings') }}">Settings</a>.</p>
<p>Start at the <a href="{{ route('dashboard') }}">Dashboard</a>.</p>
@break
@case(Role::Editor)
<p>Your role is <strong>Editor</strong>. You can add and edit items, vendors, questionnaires and stakeholders, import and export, and work the <a href="{{ route('review-queue') }}">Review queue</a>. You cannot publish items or manage users, scan tokens or settings.</p>
<p>Start at the <a href="{{ route('dashboard') }}">Dashboard</a>.</p>
@break
@case(Role::Viewer)
<p>Your role is <strong>Viewer</strong>. You can read the inventory, vendors, questionnaires, stakeholders and audit log, and export to CSV. You cannot change the data, so there is nothing you can break.</p>
<p>Start at the <a href="{{ route('dashboard') }}">Dashboard</a> for the overall picture.</p>
@break
@case(Role::PublishedViewer)
<p>Your role is <strong>Published viewer</strong>. You can read the <a href="{{ route('published') }}">Published view</a>: the items an Admin has chosen to share. You cannot change anything.</p>
@break
@endswitch
