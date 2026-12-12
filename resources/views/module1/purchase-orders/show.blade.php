{{-- 📦 MODULE 1 | 👁️ View: purchase order details and recorded status history. --}}
@extends('module1.layout')
@section('moduleContent')
<div class="p-5 sm:p-8">
    <h2 class="text-xl font-bold">Purchase Order Details</h2>
    <div class="mt-5 grid gap-4 text-sm sm:grid-cols-2">
        <div><span class="text-xs font-bold text-[#8A7777]">PO Number</span><p class="mt-1 font-bold text-[#A14646]">PO-{{ str_pad((string) $order['order_id'], 4, '0', STR_PAD_LEFT) }}</p></div>
        <div><span class="text-xs font-bold text-[#8A7777]">Current Status</span><p class="mt-1">@include('module1.purchase-orders.status-pill', ['status' => $order['order_status']])</p></div>
        <div><span class="text-xs font-bold text-[#8A7777]">Supplier Name</span><p class="mt-1 font-semibold">{{ $order['supplier_name'] }}</p></div>
        <div><span class="text-xs font-bold text-[#8A7777]">Material Name</span><p class="mt-1 font-semibold">{{ $order['material_name'] }}</p></div>
        <div><span class="text-xs font-bold text-[#8A7777]">Quantity Ordered</span><p class="mt-1">{{ $order['quantity_display'] }} {{ $order['unit'] }}@if ($order['unit_source'] === 'current') *@endif</p>@if ($order['unit_source'] === 'current')<p class="mt-1 text-[11px] text-[#8A7777]">* This older order did not record its original unit; the material's current unit is shown.</p>@endif</div>
        <div><span class="text-xs font-bold text-[#8A7777]">Order Date</span><p class="mt-1">{{ $order['order_date_display'] }}</p></div>
    </div>
    <h3 class="mt-8 text-lg font-bold">Status history</h3>
    <div class="mt-4">@include('module1.purchase-orders.timeline', ['timeline' => $order['timeline']])</div>
    <a class="mt-6 inline-block font-bold text-[#A14646]" href="{{ route('module1.purchase-orders.index') }}">Back to order tracking</a>
</div>
@endsection
