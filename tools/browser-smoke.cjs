// 🧪 Browser regression using installed Chrome and native CDP; no Node dependencies required.
const {spawn,spawnSync} = require('node:child_process');
const fs = require('node:fs'); const path=require('node:path'); const net=require('node:net');
const root=path.resolve(__dirname,'..');
const delay=ms=>new Promise(r=>setTimeout(r,ms));
async function port(){const s=net.createServer();await new Promise(r=>s.listen(0,'127.0.0.1',r));const p=s.address().port;await new Promise(r=>s.close(r));return p;}
async function retry(fn, timeout=15000){const deadline=Date.now()+timeout;let last;while(Date.now()<deadline){try{const value=await fn();if(value)return value;}catch(e){last=e;}await delay(100);}throw last||new Error('Timed out');}
let sequence=0;const pending=new Map();let socket;let php;let chrome;let errors=[];
async function send(method,params={}){const id=++sequence;return new Promise((resolve,reject)=>{pending.set(id,{resolve,reject});socket.send(JSON.stringify({id,method,params}));});}
async function evaluate(expression){const r=await send('Runtime.evaluate',{expression,returnByValue:true,awaitPromise:true});if(r.exceptionDetails)throw new Error(r.exceptionDetails.text+' '+JSON.stringify(r.exceptionDetails.exception));return r.result.value;}
async function navigate(url){await send('Page.navigate',{url});await retry(()=>evaluate(`location.href===${JSON.stringify(url)} && document.readyState==='complete'`));}
async function waitText(text){await retry(()=>evaluate(`document.body.textContent.includes(${JSON.stringify(text)})`));}
async function submit(expression, expected){try{await evaluate(expression);}catch(e){if(!/context|navigat|destroyed/i.test(e.message))throw e;}await waitText(expected);}
async function check(condition,label){if(!await evaluate(condition))throw new Error(label);console.log('PASS '+label);}
(async()=>{
    const webPort=await port();const debugPort=await port();const base='http://127.0.0.1:'+webPort;
    const fixtureEnv={...process.env,SUKA_BROWSER_FIXTURE:'browser-'+Date.now()+'.sqlite'};
    const init=spawnSync('php',['tools/preview.php','--init'],{cwd:root,windowsHide:true,env:fixtureEnv,encoding:'utf8'});
    if(init.status!==0)throw new Error(init.stdout+init.stderr);
    php=spawn('php',['-S','127.0.0.1:'+webPort,'-t','public','tools/preview.php'],{cwd:root,windowsHide:true,env:fixtureEnv,stdio:'ignore'});
    await retry(async()=>{const r=await fetch(base+'/up');return r.ok;});
    chrome=spawn('C:/Program Files/Google/Chrome/Application/chrome.exe',['--headless=new','--no-first-run','--disable-gpu','--remote-debugging-port='+debugPort,'--user-data-dir='+path.join(root,'storage/testing/chrome-profile'),'about:blank'],{windowsHide:true,stdio:'ignore'});
    const target=await retry(async()=>{const r=await fetch('http://127.0.0.1:'+debugPort+'/json/list');return (await r.json()).find(t=>t.type==='page');});
    socket=new WebSocket(target.webSocketDebuggerUrl);await new Promise((resolve,reject)=>{socket.onopen=resolve;socket.onerror=reject;});
    socket.onmessage=event=>{const data=JSON.parse(event.data);if(data.id){const p=pending.get(data.id);pending.delete(data.id);if(data.error)p.reject(new Error(data.error.message));else p.resolve(data.result);}else if(data.method==='Runtime.exceptionThrown')errors.push(data.params.exceptionDetails.text+' '+(data.params.exceptionDetails.exception?.description||''));};
    await send('Page.enable');await send('Runtime.enable');
    // Local scripts are the target of this test; skip third-party CDN/fonts to make it deterministic.
    await send('Network.enable');await send('Network.setBlockedURLs',{urls:['*cdn.tailwindcss.com*','*fonts.googleapis.com*','*fonts.gstatic.com*','*cdnjs.cloudflare.com*']});
    await navigate(base+'/module1/suppliers');
    await check(`document.querySelectorAll('form[method="post"]').length > 0 && !!document.querySelector('[name="_token"]')`,'Laravel CSRF fields present');
    await evaluate(`editSupplier({supplier_id:41,supplier_name:'Sweet Supply',contact_person:'Aisha',phone:'+60-12-555-0101',email:'aisha@example.com',address:'12 Jalan Pastry'}); document.getElementById('supplier-name').value='Browser Supplier';`);
    await submit(`document.querySelector('#supplierModal form').requestSubmit()`,'Supplier details updated.');
    await check(`document.body.textContent.includes('Browser Supplier')`,'Supplier modal PATCH updates existing record');
    await evaluate(`Array.from(document.querySelectorAll('button')).find(b=>b.textContent.includes('Add Supplier')).click(); const form=document.querySelector('#supplierModal form'); for(const [name,value] of Object.entries({supplier_name:'Temporary Browser',contact_person:'QA',phone:'+60125550101',email:'browser@example.com',address:'QA Address'}))form.elements.namedItem(name).value=value;`);
    await submit(`document.querySelector('#supplierModal form').requestSubmit()`,'Supplier added successfully.');
    await check(`document.body.textContent.includes('Temporary Browser')`,'Add Supplier resets prior edit action');
    await submit(`deleteSupplier(42,'Temporary Browser');document.getElementById('confirm-form').requestSubmit()`,'Supplier deleted.');
    await check(`!document.body.textContent.includes('Temporary Browser')`,'Unreferenced supplier DELETE submits correctly');
    await navigate(base+'/module1/purchase-orders/create');
    await check(`document.getElementById('co-material').disabled && !document.querySelector('[name="order_date"]') && !document.querySelector('[name="order_status"]')`,'Material is disabled until a supplier is chosen; no date/status inputs');
    await evaluate(`{const s=document.getElementById('co-supplier');s.value=41;s.dispatchEvent(new Event('change'));}`);
    await check(`!document.getElementById('co-material').disabled && [...document.getElementById('co-material').options].some(o=>o.value==='73')`,'Supplier selection enables that supplier\'s materials');
    await evaluate(`{const m=document.getElementById('co-material');m.value=73;m.dispatchEvent(new Event('change'));document.getElementById('co-quantity').value='0.25';document.getElementById('co-review').click();}`);
    await check(`getComputedStyle(document.getElementById('createConfirmModal')).display!=='none' && document.getElementById('cc-quantity').textContent==='0.25 kg'`,'Create confirmation modal shows the quantity with its unit');
    await evaluate(`document.getElementById('cc-back').click()`);
    await check(`document.getElementById('co-quantity').value==='0.25' && document.getElementById('co-material').value==='73'`,'Back keeps every entered value and submits nothing');
    await evaluate(`{const s=document.getElementById('co-supplier');s.value='';s.dispatchEvent(new Event('change'));}`);
    await check(`document.getElementById('co-material').disabled && document.getElementById('co-material').value===''`,'Changing the supplier resets the material');
    await evaluate(`{const s=document.getElementById('co-supplier');s.value=41;s.dispatchEvent(new Event('change'));const m=document.getElementById('co-material');m.value=73;m.dispatchEvent(new Event('change'));document.getElementById('co-review').click();}`);
    await submit(`document.getElementById('cc-confirm').click();`,'Purchase order created successfully.');
    console.log('PASS decimal PO creation through the confirmation modal');
    await navigate(base+'/module1/purchase-orders');
    await evaluate(`openOrderAction(trackedOrders[105],'receive');document.getElementById('order-action-remarks').value='Checked on arrival';`);
    await check(`document.getElementById('order-action-notice').textContent.includes('Module 3') && document.getElementById('order-action-quantity').textContent.includes('kg')`,'Receive dialog states the stock rule and shows the unit');
    await submit(`document.getElementById('order-action-form').requestSubmit()`,'Purchase order received.');
    await evaluate(`openOrderAction(trackedOrders[106],'cancel');`);
    await evaluate(`document.getElementById('order-action-form').requestSubmit()`);
    await check(`document.getElementById('order-action-error').textContent.includes('reason is required') && !document.getElementById('order-action-confirm').disabled`,'Cancel without a reason is blocked in the browser');
    await evaluate(`document.getElementById('order-action-remarks').value='No longer required'`);
    await submit(`document.getElementById('order-action-form').requestSubmit()`,'Purchase order cancelled and retained in history.');
    await evaluate(`openOrderAction(trackedOrders[107],'void');document.getElementById('order-action-remarks').value='Entered by mistake'`);
    await submit(`document.getElementById('order-action-form').requestSubmit()`,'Purchase order voided and retained in history.');
    await evaluate(`viewOrder({order_id:105,order_status:'Received',supplier_name:'Browser Supplier',material_name:'Butter',quantity_ordered:'3.25',unit:'kg',unit_source:'recorded',order_date:'2026-11-16'})`);
    await retry(()=>evaluate(`document.getElementById('detail-history').textContent.includes('Checked on arrival')`));console.log('PASS PO receive/cancel/void dialogs and history modal show reasons');
    await navigate(base+'/module3/materials');
    await check(`document.body.textContent.includes('5.25')`,'Receiving PO leaves raw-material quantity unchanged');
    await evaluate(`openAdjustment({material_id:73,material_name:'Butter',quantity_in_stock:'5.25',unit:'kg'});document.querySelector('#adjustmentModal [name="adjustment"]').value='0.25';`);
    await submit(`document.querySelector('#adjustmentModal form').requestSubmit()`,'Stock adjusted successfully.');
    await check(`document.body.textContent.includes('5.50')`,'Module 3 quick adjustment routes to stock endpoint');
    await navigate(base+'/module2/batches');
    await evaluate(`openAdjustment({batch_id:29,item_name:'Choco Jars',quantity:10});const form=document.querySelector('#adjustModal form');form.querySelector('[name="quantity"]').value=2;form.querySelector('[value="wasted"]').checked=true;toggleWastageFields();form.querySelector('[name="wastage_reason"]').value='Quality Defect';form.querySelector('[name="logged_by"]').value='Browser Staff';`);
    await submit(`document.querySelector('#adjustModal form').requestSubmit()`,'Wastage recorded and stock updated.');
    await check(`document.body.textContent.includes('8')`,'Module 2 wastage form submits independently');
    // Browser-check the malformed original form closing tag correction and responsive sidebar control.
    await navigate(base+'/module3/materials');await send('Emulation.setDeviceMetricsOverride',{width:390,height:844,deviceScaleFactor:1,mobile:true});
    await evaluate(`toggleSidebar()`);await check(`document.getElementById('sidebar').classList.contains('!block')`,'Mobile sidebar interaction retained');
    if(errors.length)throw new Error('Browser JavaScript errors: '+errors.join('\n'));
    console.log('PASS no application JavaScript exceptions; CDN resources excluded from smoke test');
})().catch(error=>{console.error(error.stack);process.exitCode=1;}).finally(async()=>{if(socket?.readyState===1){try{await send('Browser.close');}catch{}socket.close();}if(chrome)chrome.kill();if(php)php.kill();});
