{{-- 📦 MODULE 1 | 👁️ View: one confirmation dialog for Receive, Cancel and Void (text and rules are set by action-scripts). --}}
<div id="orderActionModal" class="modal-backdrop fixed inset-0 z-50 hidden items-center justify-center overflow-y-auto p-4" role="dialog" aria-modal="true" aria-labelledby="order-action-title">
    <div class="modal-panel my-auto w-full max-w-lg rounded-xl bg-white shadow-2xl">
        <div class="flex items-center justify-between border-b border-[#F0E4E2] px-6 py-5">
            <h2 id="order-action-title" class="text-xl font-bold">Confirm purchase order action</h2>
            <button id="order-action-close" class="text-[#BBA5A3] hover:text-[#A14646]" type="button" aria-label="Close" onclick="closeOrderAction()"><i class="fa-solid fa-xmark text-xl"></i></button>
        </div>
        <form id="order-action-form" action="#" method="post" class="p-6" novalidate>
            @csrf
            <input id="order-action-name" name="order_action" type="hidden">
            <input id="order-action-id" name="order_id" type="hidden">
            <p id="order-action-intro" class="text-sm leading-relaxed text-[#6F5A59]"></p>
            <div class="mt-4 grid gap-4 rounded-lg bg-[#FFF9F7] p-4 text-sm sm:grid-cols-2">
                <div><div class="text-xs font-bold text-[#8A7777]">Purchase Order</div><div id="order-action-po" class="mt-1 font-bold text-[#A14646]"></div></div>
                <div><div class="text-xs font-bold text-[#8A7777]">Quantity</div><div id="order-action-quantity" class="mt-1 font-semibold"></div></div>
                <div><div class="text-xs font-bold text-[#8A7777]">Supplier</div><div id="order-action-supplier" class="mt-1 font-semibold"></div></div>
                <div><div class="text-xs font-bold text-[#8A7777]">Material</div><div id="order-action-material" class="mt-1 font-semibold"></div></div>
                <div id="order-action-unit-note" class="hidden text-[11px] text-[#8A7777] sm:col-span-2">* This older order did not record its original unit; the material's current unit is shown.</div>
            </div>
            <div id="order-action-notice" class="mt-4 rounded-lg border border-[#F0CCCC] bg-[#FFF0F0] px-4 py-3 text-xs leading-relaxed text-[#A14646]" role="note"></div>
            <label class="mt-4 block text-xs font-bold text-[#6F5A59]"><span id="order-action-label">Remarks</span>
                <textarea id="order-action-remarks" class="field mt-2" name="remarks" rows="3" maxlength="500"></textarea>
            </label>
            <div class="mt-1 flex items-start justify-between gap-3 text-[11px]"><span id="order-action-error" class="font-semibold text-[#A14646]" role="alert"></span><span id="order-action-count" class="shrink-0 text-[#8A7777]">0/500</span></div>
            <div class="mt-6 flex justify-end gap-3">
                <button id="order-action-back" class="rounded-lg border border-[#EEDBD7] px-4 py-2.5 text-sm font-bold text-[#8A7777]" type="button" onclick="closeOrderAction()">Back</button>
                <button id="order-action-confirm" class="action-button rounded-lg px-5 py-2.5 text-sm font-bold text-white disabled:cursor-not-allowed disabled:opacity-60" type="submit">Confirm</button>
            </div>
        </form>
    </div>
</div>
