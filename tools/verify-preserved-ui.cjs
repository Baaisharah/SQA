// Verify the preserved visual foundations without executing the original procedural pages.
const fs=require('node:fs');const path=require('node:path');const assert=require('node:assert/strict');
const root=path.resolve(__dirname,'..');const read=p=>fs.readFileSync(path.join(root,p),'utf8').replace(/\r\n/g,'\n'); // line endings differ by checkout (autocrlf)
for(const [original,blade] of [['dashboard.php','dashboard.blade.php'],['module1_supplier_order.php','module1/layout.blade.php'],['module2_inventory_expiry.php','module2/batches/index.blade.php'],['module3_ingredient_raw.php','module3/layout.blade.php']]){
    const before=read('legacy/'+original),after=read('resources/views/'+blade);
    assert.deepEqual([...before.matchAll(/<style>[\s\S]*?<\/style>/g)].map(m=>m[0]),[...after.matchAll(/<style>[\s\S]*?<\/style>/g)].map(m=>m[0]),original+' CSS changed');
    for(const url of ['https://cdn.tailwindcss.com','https://fonts.googleapis.com','https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css'])assert.ok(after.includes(url),original+' external asset changed');
    assert.equal(after.includes('toggleSidebar()'),before.includes('toggleSidebar()'),original+' responsive sidebar control changed');
    console.log('PASS unchanged CSS and visual assets: '+original);
}
assert.deepEqual(fs.readFileSync(path.join(root,'legacy/sukadessertlogo.jpg')),fs.readFileSync(path.join(root,'public/sukadessertlogo.jpg')));
console.log('PASS original logo is byte-identical');
