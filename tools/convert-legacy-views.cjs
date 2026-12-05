// One-time, bounded UI migration. Reads originals; writes only resources/views and public/logo.
const fs = require('node:fs');
const path = require('node:path');
const root = path.resolve(__dirname, '..');
function save(file, value) { const target = path.join(root, file); fs.mkdirSync(path.dirname(target), {recursive:true}); fs.writeFileSync(target, value); }
const icons = {1:'📦', 2:'📅', 3:'🧱'};
function blade(html, module) {
    html = html.replace(/<input name="csrf_token" type="hidden" value="<\?= e\(\$csrfToken\) \?>">/g, '@csrf');
    html = html.replace(/<\?php \$pendingOrders = array_filter\([\s\S]*?\?>/g, '');
    html = html.replace(/<\?php \$alerts = array_filter\([\s\S]*?\?>/g, '');
    html = html.replace(/stockStatus\(\(float\) \$material\['quantity_in_stock'\], \(float\) \$material\['reorder_level'\]\)/g, "$material['stock_status']");
    html = html.replace(/<\?=([\s\S]*?)\?>/g, (_, value) => {
        let expr = value.trim();
        if (expr.startsWith('e(')) expr = expr.slice(2,-1);
        if (expr.startsWith('htmlspecialchars(')) expr = expr.slice(17).replace(/,\s*ENT_QUOTES,\s*'UTF-8'\)$/, '');
        if (expr.startsWith('json_encode(')) return '{!! '+expr+' !!}'; // All existing calls use JSON_HEX_* flags.
        return '{{ '+expr+' }}';
    });
    html = html.replace(/<\?php([\s\S]*?)\?>/g, (_, value) => {
        const s = value.trim();
        if (s.startsWith('foreach ') || s.startsWith('if ') || s.startsWith('elseif ')) return '@'+s.replace(/:$/, '');
        if (s === 'else:') return '@else';
        if (s === 'endif;' || s === 'endforeach;') return '@'+s.slice(0,-1);
        if (s.startsWith('echo ')) return '{{ '+s.slice(5).replace(/;$/, '')+' }}';
        return '@php '+s+' @endphp';
    });
    const destinations = {
        'module1_supplier_order.php?tab=create-order':'module1.purchase-orders.create',
        'module1_supplier_order.php':'module1.suppliers.index', 'module2_inventory_expiry.php':'module2.batches.index',
        'module3_ingredient_raw.php':'module3.materials.index', 'dashboard.php':'dashboard',
    };
    for (const [old, route] of Object.entries(destinations)) html = html.replaceAll('href="'+old+'"', 'href="{{ route(\''+route+'\') }}"');
    html = html.replaceAll('src="sukadessertlogo.jpg"', 'src="{{ asset(\'sukadessertlogo.jpg\') }}"');
    if (module === 1) html = html.replaceAll('href="?tab={{ $tab }}"', `href="{{ route(match ($tab) { 'suppliers' => 'module1.suppliers.index', 'create-order' => 'module1.purchase-orders.create', 'orders' => 'module1.purchase-orders.index', default => 'module1.purchase-orders.receiving' }) }}"`);
    if (module === 3) {
        html = html.replaceAll('href="?tab={{ $tab }}"', `href="{{ route(match ($tab) { 'materials' => 'module3.materials.index', 'add-material' => 'module3.materials.create', default => 'module3.materials.adjustments' }) }}"`);
        html = html.replaceAll('href="?tab=materials"', `href="{{ route('module3.materials.index') }}"`).replaceAll('href="?tab=add-material"', `href="{{ route('module3.materials.create') }}"`);
    }
    html = html.replace(/<input type="hidden" name="tab" value="[^"]*">/g, '');
    // Native server validation messages use the existing flash styling.
    html = html.replace('@if ($flash)', `@if ($errors->any())<div class="mb-5 rounded-xl border border-[#F0C5C5] bg-[#FCECEC] px-5 py-4 text-sm text-[#A14646]" role="alert">@foreach ($errors->all() as $message)<p>{{ $message }}</p>@endforeach</div>@endif\n@if ($flash)`);
    return html.replace(/@(endif|endforeach|else|endphp)(?=@)/g, '@$1\n').replaceAll('</form method="get">', '</form>');
}
function routing(module) {
    const routes = module === 1 ? {
        create_supplier:['module1.suppliers.store','POST','supplier_id'], update_supplier:['module1.suppliers.update','PATCH','supplier_id'], delete_supplier:['module1.suppliers.destroy','DELETE','supplier_id'],
        create_order:['module1.purchase-orders.store','POST','order_id'],
    } : module === 2 ? {create_batch:['module2.batches.store','POST','batch_id'],update_stock:['module2.batches.adjust','POST','batch_id'],delete_batch:['module2.batches.destroy','DELETE','batch_id']} : {
        create_material:['module3.materials.store','POST','material_id'],update_material:['module3.materials.update','PATCH','material_id'],delete_material:['module3.materials.destroy','DELETE','material_id'],adjust_stock:['module3.materials.adjust','POST','material_id'],
    };
    let definitions = Object.entries(routes).map(([action,[name,method,id]]) => `${action}: {url: {{ Illuminate\\Support\\Js::from(route('${name}'${action.startsWith('create_') ? '' : ", '__ID__'"})) }}, method: '${method}', id: '${id}'}`).join(',\n');
    if(module === 1) definitions += `,\nupdate_order_status: {urls: {Received: {{ Illuminate\\Support\\Js::from(route('module1.purchase-orders.receive','__ID__')) }}, Cancelled: {{ Illuminate\\Support\\Js::from(route('module1.purchase-orders.cancel','__ID__')) }}, Voided: {{ Illuminate\\Support\\Js::from(route('module1.purchase-orders.void','__ID__')) }}}, method:'POST', id:'order_id'}`;
    return `<script>\n// UI routing only: validation and workflows live in this module's Requests and Services.\nconst formRoutes = {${definitions}};
function prepareModuleForm(form) {
    const action = form.querySelector('[name="action"]')?.value; const config = formRoutes[action]; if (!config) return;
    const id = form.querySelector('[name="'+config.id+'"]')?.value || '';
    const endpoint = config.urls ? config.urls[form.querySelector('[name="order_status"]').value] : config.url;
    if (!endpoint) throw new Error('Unsupported form action');
    form.action = endpoint.replace('__ID__', encodeURIComponent(id));
    let method = form.querySelector('[name="_method"]');
    if (!method) { method = document.createElement('input'); method.type='hidden'; method.name='_method'; form.append(method); }
    method.value = config.method;
}
document.querySelectorAll('form[method="post"]').forEach(form => { form.addEventListener('submit', () => prepareModuleForm(form)); });
const previousInput = @json(old());
if (previousInput.action) {
    const oldAction = previousInput.action;
    const form = oldAction === 'update_supplier' ? document.querySelector('#supplierModal form') : Array.from(document.querySelectorAll('form[method="post"]')).find(f => f.querySelector('[name="action"]')?.value === oldAction);
    if (form) { form.querySelector('[name="action"]').value=oldAction; for (const [name,value] of Object.entries(previousInput)) { if (['_token','_method','action'].includes(name)) continue; const field = form.elements.namedItem(name); if (field && typeof value === 'string') field.value = value; } const modal = form.closest('[role="dialog"]'); if(modal) openModal(modal.id); }
}
</script>`;
}
function initialActions(html, module) {
    return html.replace(/<form\b[^>]*>[\s\S]*?<\/form>/g, form => {
        if (!/method="post"/.test(form)) return form;
        const action = form.match(/name="action" type="hidden" value="([^"]+)"/)?.[1];
        const route = ({create_supplier:'module1.suppliers.store',create_order:'module1.purchase-orders.store',create_batch:'module2.batches.store',create_material:'module3.materials.store'})[action];
        // Dynamic edit/delete IDs are filled by the existing modal controls, then routed on submit.
        const fallback = module===1 ? 'module1.purchase-orders.show' : module===2 ? 'module2.batches.destroy' : 'module3.materials.update';
        return form.replace('<form', `<form action="{{ route('${route || fallback}'${route ? '' : ", '__ID__'"}) }}"`);
    });
}
function writeModule(number, file, tabs) {
    const raw = fs.readFileSync(path.join(root,file),'utf8');
    let html = raw.slice(raw.indexOf('<!DOCTYPE html>'));
    if (tabs) {
        const start = html.indexOf(tabs[0][0]); const end = html.indexOf('<?php endif; ?></section>', start);
        if(start < 0 || end < 0) throw new Error('Missing tab boundaries '+file);
        const section = html.slice(start, end);
        for(let i=0; i<tabs.length; i++) {
            const [marker,name] = tabs[i]; const from = section.indexOf(marker)+marker.length;
            const to = i+1 < tabs.length ? section.indexOf(tabs[i+1][0]) : section.length;
            let content = section.slice(from,to);
            if (number===1 && name==='purchase-orders/create') content = content.replace('name="quantity_ordered" type="number" min="1"', 'name="quantity_ordered" type="number" min="0.01" step="0.01"');
            save(`resources/views/module${number}/${name}.blade.php`, `{{-- ${icons[number]} MODULE ${number} | 👁️ View: ${name} --}}\n@extends('module${number}.layout')\n@section('moduleContent')\n`+initialActions(blade(content,number),number)+'\n@endsection\n');
        }
        html = html.slice(0,start)+"@yield('moduleContent')"+html.slice(end+'<?php endif; ?>'.length);
    }
    html = initialActions(blade(html,number),number);
    if(number===1) {
        html = html.replace('and its related purchase orders will be deleted.', 'will be deleted only if no materials or purchase orders reference it.');
        html = html.replace("document.getElementById('order-action-form').submit();", "prepareModuleForm(document.getElementById('order-action-form')); document.getElementById('order-action-form').submit();");
        // Put legacy trailing modals inside body so dialog event handlers see every dialog.
        html = html.replace('</body>\r\n</html>', '').replace('</body>\n</html>', '');
        html += '\n</body>\n</html>';
    }
    html = html.replace('</main>', `@include('shared.pagination', ['paginator' => $pagination])${number===3 ? "@if ($activeTab === 'adjustments')@include('shared.pagination', ['paginator' => $alertPagination])@endif" : ''}</main>`);
    html = html.replace('</body>', routing(number)+'\n</body>');
    // Reset Add Supplier after an edit without changing the existing modal UI.
    if(number===1) html = html.replace("onclick=\"openModal('supplierModal')\"", `onclick="document.querySelector('#supplierModal form').reset(); document.getElementById('supplier-action').value='create_supplier'; document.getElementById('supplier-id').value=''; document.getElementById('supplier-title').textContent='Add supplier'; document.getElementById('supplier-submit').textContent='Save supplier'; openModal('supplierModal')"`);
    // Inserted validation markup also needs separators between adjacent directives.
    html = html.replace(/@(endif|endforeach|else|endphp)(?=@)/g, '@$1\n');
    save(`resources/views/module${number}/${tabs?'layout':'batches/index'}.blade.php`, `{{-- ${icons[number]} MODULE ${number} | 👁️ View: preserved page shell and modals --}}\n`+html);
}
writeModule(1, 'module1_supplier_order.php', [
    ["<?php if ($activeTab === 'suppliers'): ?>",'suppliers/index'],
    ["<?php elseif ($activeTab === 'create-order'): ?>",'purchase-orders/create'],
    ["<?php elseif ($activeTab === 'orders'): ?>",'purchase-orders/tracking'],
    ["<?php else: ?>\r\n            <div class=\"p-5 sm:p-8\"><div class=\"mb-6\"><div class=\"mb-2 text-xs font-bold uppercase tracking-[.18em] text-[#EB895B]\">Receiving desk",'purchase-orders/receive'],
]);
// The receiving marker includes its leading HTML; restore it to the extracted receiving view.
let receivePath='resources/views/module1/purchase-orders/receive.blade.php';
let receiving=fs.readFileSync(path.join(root,receivePath),'utf8');
receiving=receiving.replace("@section('moduleContent')\n", "@section('moduleContent')\n<div class=\"p-5 sm:p-8\"><div class=\"mb-6\"><div class=\"mb-2 text-xs font-bold uppercase tracking-[.18em] text-[#EB895B]\">Receiving desk");save(receivePath,receiving);
writeModule(2,'module2_inventory_expiry.php');
writeModule(3,'module3_ingredient_raw.php',[
    ["<?php if ($activeTab === 'materials'): ?>",'materials/index'],
    ["<?php elseif ($activeTab === 'add-material'): ?>",'materials/create'],
    ["<?php else: ?>\r\n            <div class=\"p-5 sm:p-8\"><div class=\"mb-6\"><div class=\"mb-2 text-xs font-bold uppercase tracking-[.18em] text-[#EB895B]\">Stock control desk",'materials/adjustments'],
]);
let adjustPath='resources/views/module3/materials/adjustments.blade.php';
let adjusting=fs.readFileSync(path.join(root,adjustPath),'utf8');
adjusting=adjusting.replace("@section('moduleContent')\n", "@section('moduleContent')\n<div class=\"p-5 sm:p-8\"><div class=\"mb-6\"><div class=\"mb-2 text-xs font-bold uppercase tracking-[.18em] text-[#EB895B]\">Stock control desk");save(adjustPath,adjusting);
let dashboard=fs.readFileSync(path.join(root,'dashboard.php'),'utf8');
save('resources/views/dashboard.blade.php','{{-- 👁️ Shared read-only dashboard; original HTML/CSS preserved. --}}\n'+blade(dashboard.slice(dashboard.indexOf('<!DOCTYPE html>')),0));
fs.copyFileSync(path.join(root,'sukadessertlogo.jpg'),path.join(root,'public/sukadessertlogo.jpg'));
for (const dir of ['bootstrap/cache','storage/framework/cache/data','storage/framework/sessions','storage/framework/views','storage/logs','app/Modules/Module2InventoryExpiry/Policies','app/Modules/Module3RawMaterials/Policies']) save(dir+'/.gitignore', '*\n!.gitignore\n');
console.log('Converted four legacy pages; originals remain unchanged.');
