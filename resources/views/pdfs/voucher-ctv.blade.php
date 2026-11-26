@include('pdfs.partials.voucher-base', [
    'docTitle' => 'Cattle Transfer Voucher (CTV)',
    'partyLeftLabel' => 'Source Operating Unit',
    'partyLeftValue' => $voucher->sourceUnit ? "{$voucher->sourceUnit->name} ({$voucher->sourceUnit->code})" : '—',
    'partyRightLabel' => 'Destination Operating Unit',
    'partyRightValue' => $voucher->destinationUnit ? "{$voucher->destinationUnit->name} ({$voucher->destinationUnit->code})" : '—',
])
