@include('pdfs.partials.voucher-base', [
    'docTitle' => 'Sales Issue Voucher (SIV)',
    'partyLeftLabel' => 'Source Operating Unit',
    'partyLeftValue' => $voucher->sourceUnit ? "{$voucher->sourceUnit->name} ({$voucher->sourceUnit->code})" : '—',
    'partyRightLabel' => 'External Buyer',
    'partyRightValue' => trim(($voucher->external_party_name ?? '—') . ($voucher->external_party_contact ? " · {$voucher->external_party_contact}" : '')),
])
