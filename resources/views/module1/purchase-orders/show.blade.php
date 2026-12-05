{{-- 📦 MODULE 1 | 👁️ View: purchase order details and recorded status history. --}}
@extends('module1.layout')
@section('moduleContent')
<div class="p-5 sm:p-8">
    <h2 class="text-xl font-bold">Purchase Order Details</h2>
    <div class="mt-5 grid gap-4 text-sm sm:grid-cols-2">
        <div><span class="text-[#8A7777]">PO Number</span><p class="font-bold text-[#A14646]">PO-{{ str_pad((string) $order['order_id'], 4, '0', STR_PAD_LEFT) }}</p></div>
        <div><span class="text-[#8A7777]">Current Status</span><p class="font-bold">{{ $order['order_status'] }}</p></div>
        <div><span class="text-[#8A7777]">Supplier Name</span><p>{{ $order['supplier_name'] }}</p></div>
        <div><span class="text-[#8A7777]">Material Name</span><p>{{ $order['material_name'] }}</p></div>
        <div><span class="text-[#8A7777]">Quantity Ordered</span><p>{{ $order['quantity_ordered'] }} {{ $order['unit'] }}</p></div>
        <div><span class="text-[#8A7777]">Order Date</span><p>{{ $order['order_date'] }}</p></div>
    </div>
    <h3 class="mt-6 text-lg font-bold">Status history</h3>
    <ul class="mt-3 space-y-3 text-sm">
        @forelse ($order['status_history'] as $entry)
        <li class="rounded-lg border border-[#F0E4E2] p-3"><strong>{{ $entry['from_status'] ?? 'Initial record' }} → {{ $entry['to_status'] }}</strong><div class="mt-1 text-xs text-[#8A7777]">{{ $entry['changed_at'] }}</div><p class="mt-1">{{ $entry['remarks'] }}</p></li>
        @empty
        <li class="text-[#8A7777]">No status history has been recorded.</li>
        @endforelse
    </ul>
    <a class="mt-5 inline-block font-bold text-[#A14646]" href="{{ route('module1.purchase-orders.index') }}">Back to order tracking</a>
</div>
@endsection
