// Finish bounded presentation changes after converting the legacy views.
const fs = require('node:fs');
const path = require('node:path');
const root=path.resolve(__dirname,'..');
function read(p){return fs.readFileSync(path.join(root,p),'utf8');}
function save(p,s){fs.mkdirSync(path.dirname(path.join(root,p)),{recursive:true});fs.writeFileSync(path.join(root,p),s);}
const file='resources/views/module1/layout.blade.php';
let html=read(file);
html=html.replace("openModal('orderDetailsModal'); }", "openModal('orderDetailsModal'); loadOrderHistory(order.order_id); }");
html=html.replace('<div id="detail-date" class="mt-1"></div></div></div>', '<div id="detail-date" class="mt-1"></div></div><div class="sm:col-span-2"><h3 class="text-sm font-bold">Status history</h3><div id="detail-history" class="mt-2 space-y-2" aria-live="polite"></div></div></div>');
html=html.replace('</body>', `<script>
let historyRequest = 0;
async function loadOrderHistory(id) {
    const request = ++historyRequest; const target = document.getElementById('detail-history'); target.textContent = 'Loading history…';
    try {
        const response = await fetch({{ Illuminate\\Support\\Js::from(route('module1.purchase-orders.show','__ID__')) }}.replace('__ID__', id), {headers:{Accept:'application/json'}});
        if(!response.ok) throw new Error('History unavailable'); const order = await response.json(); if(request !== historyRequest) return;
        target.replaceChildren();
        for(const entry of order.status_history) { const row = document.createElement('p'); row.className='rounded-lg border border-[#F0E4E2] p-3 text-xs'; row.textContent = (entry.from_status || 'Initial record') + ' → ' + entry.to_status + ' · ' + entry.changed_at + (entry.remarks ? ' · '+entry.remarks : ''); target.append(row); }
        if (!order.status_history.length) target.textContent = 'No status history has been recorded.';
    } catch(error) { if(request === historyRequest) target.textContent = 'History could not be loaded. Please try again.'; }
}
// The original details/update dialogs were after the closing HTML tag; all are now inside body.
document.querySelectorAll('#orderDetailsModal, #orderUpdateModal').forEach(modal => modal.addEventListener('click', event => {if(event.target === modal) closeModal(modal.id);}));
</script>\n</body>`);
// Keep modals in their module and responsibility folders while preserving their markup.
for(const [id,next,destination] of [
    ['supplierModal','confirmModal','module1/suppliers/form'],
    ['orderDetailsModal','orderUpdateModal','module1/purchase-orders/details-modal'],
]) {
    const from=html.indexOf('<div id="'+id+'"'); const to=html.indexOf('<div id="'+next+'"',from);
    if(from<0 || to<0) throw new Error('Missing modal '+id);
    save('resources/views/'+destination+'.blade.php', '{{-- 📦 MODULE 1 | 👁️ View: '+id+' --}}\n'+html.slice(from,to));
    html=html.slice(0,from)+"@include('"+destination.replaceAll('/','.')+"')\n"+html.slice(to);
}
save(file,html);
// The Add button is in a child template, so reset it there after supplier edits.
const supplierFile='resources/views/module1/suppliers/index.blade.php';
save(supplierFile,read(supplierFile).replace('onclick="openModal(\'supplierModal\')"', `onclick="document.querySelector('#supplierModal form').reset(); document.getElementById('supplier-action').value='create_supplier'; document.getElementById('supplier-id').value=''; document.getElementById('supplier-title').textContent='Add supplier'; document.getElementById('supplier-submit').textContent='Save supplier'; openModal('supplierModal')"`));
// Remove misleading cascade wording from the material-delete confirmation.
const materialFile='resources/views/module3/layout.blade.php';
save(materialFile,read(materialFile).replace('will be permanently deleted.', 'will be deleted only if no purchase orders reference it.').replace("const status = Number(material.quantity_in_stock) <= 0 ? 'Out of Stock' : (Number(material.quantity_in_stock) <= Number(material.reorder_level) ? 'Low Stock' : 'Available');", 'const status = material.stock_status;'));
console.log('Finished preserved modal UI and purchase-order audit display.');
