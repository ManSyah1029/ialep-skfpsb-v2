@include('pdfs.partials.voucher-base', [
    'docTitle' => 'Cattle Receival Form (CRF)',
    'partyLeftLabel' => 'Origin / External Supplier',
    'partyLeftValue' => $voucher->sourceUnit
        ? "{$voucher->sourceUnit->name} ({$voucher->sourceUnit->code})"
        : trim(($voucher->external_party_name ?? 'External Supplier') . ($voucher->external_party_contact ? " · {$voucher->external_party_contact}" : '')),
    'partyRightLabel' => 'Receiving Operating Unit',
    'partyRightValue' => $voucher->destinationUnit ? "{$voucher->destinationUnit->name} ({$voucher->destinationUnit->code})" : '-',
])
