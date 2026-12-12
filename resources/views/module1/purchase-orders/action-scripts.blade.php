{{-- 📦 MODULE 1 | 🖱️ Script: Receive / Cancel / Void confirmation. UI only; rules are enforced by the Requests and PurchaseOrderService. --}}
<script>
const orderActionUrls = {
    receive: {{ Illuminate\Support\Js::from(route('module1.purchase-orders.receive', '__ID__')) }},
    cancel: {{ Illuminate\Support\Js::from(route('module1.purchase-orders.cancel', '__ID__')) }},
    void: {{ Illuminate\Support\Js::from(route('module1.purchase-orders.void', '__ID__')) }},
};
const orderActionText = {
    receive: {title: 'Receive Purchase Order', intro: 'Confirm that the goods for this order have been delivered.', label: 'Remarks (optional)', required: false, confirm: 'Confirm Receipt',
        notice: 'This action cannot be undone. Receiving does not change raw-material stock: update the stock separately in Module 3.'},
    cancel: {title: 'Cancel Purchase Order', intro: 'Cancel a valid order that is no longer required. The order stays in the list and in the status history.', label: 'Reason for cancellation (required)', required: true, confirm: 'Confirm Cancellation',
        notice: 'This action cannot be undone. A reason is required and is saved in the status history.'},
    void: {title: 'Void Purchase Order', intro: 'Void an order that was created incorrectly. The order stays in the list and in the status history.', label: 'Reason for voiding (required)', required: true, confirm: 'Confirm Void',
        notice: 'This action cannot be undone. A reason is required and is saved in the status history.'},
};
@php
    $trackedOrders = [];
    foreach ($orders as $o) { $trackedOrders[$o['order_id']] = \Illuminate\Support\Arr::only($o, ['order_id', 'order_status', 'supplier_name', 'material_name', 'quantity_ordered', 'quantity_display', 'unit', 'unit_source']); }
@endphp
const trackedOrders = {!! json_encode($trackedOrders, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_FORCE_OBJECT) !!};
let orderActionSubmitting = false;
const orderActionEl = id => document.getElementById('order-action-' + id);
function updateOrderActionCount() { orderActionEl('count').textContent = orderActionEl('remarks').value.length + '/500'; }
function resetOrderActionState() {
    orderActionSubmitting = false;
    for (const id of ['confirm', 'back', 'close']) orderActionEl(id).disabled = false;
    orderActionEl('confirm').textContent = orderActionText[orderActionEl('name').value]?.confirm || 'Confirm';
}
function openOrderAction(order, action, remarks = '', error = '') {
    const text = orderActionText[action]; if (!text) return;
    resetOrderActionState();
    orderActionEl('name').value = action; orderActionEl('id').value = order.order_id;
    orderActionEl('form').action = orderActionUrls[action].replace('__ID__', encodeURIComponent(order.order_id));
    orderActionEl('title').textContent = text.title; orderActionEl('intro').textContent = text.intro; orderActionEl('notice').textContent = text.notice;
    orderActionEl('po').textContent = 'PO-' + String(order.order_id).padStart(4, '0'); orderActionEl('supplier').textContent = order.supplier_name; orderActionEl('material').textContent = order.material_name;
    orderActionEl('quantity').textContent = (order.quantity_display ?? order.quantity_ordered) + ' ' + order.unit + (order.unit_source === 'current' ? ' *' : '');
    orderActionEl('unit-note').classList.toggle('hidden', order.unit_source !== 'current');
    orderActionEl('label').textContent = text.label; orderActionEl('remarks').required = text.required; orderActionEl('remarks').value = remarks; updateOrderActionCount();
    const stale = order.order_status !== 'Pending';
    orderActionEl('error').textContent = stale && !error ? 'This purchase order is no longer Pending, so it can no longer be changed.' : error;
    orderActionEl('confirm').disabled = stale; orderActionEl('confirm').textContent = text.confirm;
    openModal('orderActionModal'); orderActionEl('remarks').focus();
}
function closeOrderAction() { if (!orderActionSubmitting) closeModal('orderActionModal'); }
orderActionEl('remarks').addEventListener('input', () => { updateOrderActionCount(); orderActionEl('error').textContent = ''; });
orderActionEl('form').addEventListener('submit', event => {
    if (orderActionSubmitting) { event.preventDefault(); return; }               // a second click/Enter while the first is processing
    const text = orderActionText[orderActionEl('name').value];
    if (!text || (text.required && orderActionEl('remarks').value.trim() === '')) {
        event.preventDefault(); orderActionEl('error').textContent = 'A reason is required.'; orderActionEl('remarks').focus(); return;
    }
    orderActionSubmitting = true;
    orderActionEl('confirm').innerHTML = '<i class="fa-solid fa-circle-notch fa-spin mr-2"></i>Processing…';
    orderActionEl('confirm').disabled = true; orderActionEl('back').disabled = true; orderActionEl('close').disabled = true;
});
orderActionEl('form').closest('[role="dialog"]').addEventListener('click', event => { if (event.target === event.currentTarget) closeOrderAction(); });
window.addEventListener('pageshow', event => { if (event.persisted) resetOrderActionState(); });
// After a server-side REASON/REMARKS error the page reloads: reopen that same dialog with the typed text and the message.
// Other failures (already finalised, stale page) are explained in the page banner and no dialog is reopened.
const previousOrderAction = @json(old('order_action')); const previousOrderId = @json(old('order_id'));
if (previousOrderAction && trackedOrders[previousOrderId] && @json($errors->has('remarks'))) {
    openOrderAction(trackedOrders[previousOrderId], previousOrderAction, @json((string) old('remarks', '')), @json($errors->first('remarks')));
}
</script>
