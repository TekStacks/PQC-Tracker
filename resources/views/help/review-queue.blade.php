<p>Scan results that differ from the inventory. Nothing changes until you accept it.</p>
<p>Each entry is one host and port. A server with three open ports has three entries, and each becomes its own item.</p>
<h3>The badge</h3>
<ul>
<li><strong>New:</strong> not in Items yet. Accepting adds it.</li>
<li><strong>Changed:</strong> an item's results differ. Accepting updates only the ticked fields.</li>
<li><strong>Unreachable:</strong> an item did not answer. Accepting records the error and keeps its other values.</li>
</ul>
<h3>What to look for</h3>
<ul>
<li><strong>Scan error:</strong> no TLS connection was made. The port is closed or filtered, or the service is not encrypted. Dismiss it unless it should be encrypted.</li>
<li><strong>PQ hybrid key exchange:</strong> Yes means a post-quantum key exchange is already offered. No means it needs work: note who can change it on the item.</li>
<li><strong>Suggested:</strong> a value offered for an empty field. It starts unticked.</li>
<li><strong>Link to an item:</strong> for a New entry that is already in Items under another address, or was added by hand without one. It updates that item instead of adding a second.</li>
</ul>
<h3>In order</h3>
<ol>
<li>Dismiss the entries with a scan error. A dismissed result stays out until it changes.</li>
<li>Link any entry already in Items.</li>
<li>Accept the rest, then give each item a name, an owner and a priority.</li>
</ol>
