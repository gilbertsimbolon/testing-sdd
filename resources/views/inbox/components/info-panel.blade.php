@php
    $statusClasses = ['succeeded' => 'bg-label-success', 'failed' => 'bg-label-danger', 'refunded' => 'bg-label-secondary'];
    $statusLabels = ['succeeded' => 'Berhasil', 'failed' => 'Gagal', 'refunded' => 'Dikembalikan'];
    $addressParts = $contactDetails ? array_filter([$contactDetails->address1, $contactDetails->city, $contactDetails->state, $contactDetails->postalCode, $contactDetails->country]) : [];
@endphp
<ul class="nav nav-tabs nav-fill info-tabs" role="tablist">
    <li class="nav-item" role="presentation">
        <button class="nav-link active" data-bs-toggle="tab" data-bs-target="#infoTabContact" type="button" role="tab">Kontak</button>
    </li>
    <li class="nav-item" role="presentation">
        <button class="nav-link" data-bs-toggle="tab" data-bs-target="#infoTabPayments" type="button" role="tab">Pembayaran</button>
    </li>
</ul>

<div class="tab-content pt-3">
    <div class="tab-pane fade show active" id="infoTabContact" role="tabpanel">
        @if ($contactDetails === null)
            <p class="text-muted mb-0">Detail kontak tidak tersedia.</p>
        @else
            <div class="text-center mb-3">
                <span class="avatar"><span class="avatar-initial">{{ mb_strtoupper(mb_substr($contactDetails->fullName() ?: ($conversation->contact_name ?: '?'), 0, 1)) }}</span></span>
                @php($displayName = $contactDetails->fullName() ?: ($conversation->contact_name ?: 'Tanpa nama'))
                <h3 class="h6 mt-2 mb-0"><button type="button" class="copyable" data-copy="{{ $displayName }}" title="Klik untuk menyalin">{{ $displayName }}</button></h3>
                @if ($contactDetails->companyName)
                    <small class="text-muted"><button type="button" class="copyable" data-copy="{{ $contactDetails->companyName }}" title="Klik untuk menyalin">{{ $contactDetails->companyName }}</button></small>
                @endif
            </div>

            <dl class="info-list mb-0">
                @if ($contactDetails->email)
                    <dt>Email</dt><dd><button type="button" class="copyable" data-copy="{{ $contactDetails->email }}" title="Klik untuk menyalin">{{ $contactDetails->email }}</button></dd>
                @endif
                @if ($contactDetails->phone)
                    <dt>Telepon</dt><dd><button type="button" class="copyable" data-copy="{{ $contactDetails->phone }}" title="Klik untuk menyalin">{{ $contactDetails->phone }}</button></dd>
                @endif
                @if ($addressParts !== [])
                    <dt>Alamat</dt><dd><button type="button" class="copyable" data-copy="{{ implode(', ', $addressParts) }}" title="Klik untuk menyalin">{{ implode(', ', $addressParts) }}</button></dd>
                @endif
                @if ($contactDetails->timezone)
                    <dt>Zona waktu</dt><dd><button type="button" class="copyable" data-copy="{{ $contactDetails->timezone }}" title="Klik untuk menyalin">{{ $contactDetails->timezone }}</button></dd>
                @endif
                @if ($contactDetails->source)
                    <dt>Sumber</dt><dd><button type="button" class="copyable" data-copy="{{ $contactDetails->source }}" title="Klik untuk menyalin">{{ $contactDetails->source }}</button></dd>
                @endif
                @if ($contactDetails->dnd)
                    <dt>Do Not Disturb</dt><dd><span class="badge bg-label-danger">Aktif</span></dd>
                @endif
                @if ($contactDetails->tags !== [])
                    <dt>Tag</dt>
                    <dd>
                        @foreach ($contactDetails->tags as $tag)
                            <button type="button" class="copyable badge bg-label-primary" data-copy="{{ $tag }}" title="Klik untuk menyalin">{{ $tag }}</button>
                        @endforeach
                    </dd>
                @endif
                @foreach ($contactDetails->customFields as $field)
                    @php($fieldValue = is_scalar($field['value']) ? (string) $field['value'] : (string) json_encode($field['value']))
                    <dt>{{ $field['key'] }}</dt><dd><button type="button" class="copyable" data-copy="{{ $fieldValue }}" title="Klik untuk menyalin">{{ $fieldValue }}</button></dd>
                @endforeach
            </dl>
        @endif
    </div>

    <div class="tab-pane fade" id="infoTabPayments" role="tabpanel">
        @forelse ($paymentHistory as $payment)
            <div class="payment-card">
                <div class="d-flex justify-content-between gap-2">
                    <strong class="text-truncate">
                        @if ($payment['product'])
                            <button type="button" class="copyable" data-copy="{{ $payment['product'] }}" title="Klik untuk menyalin">{{ $payment['product'] }}</button>
                        @else
                            Produk tidak diketahui
                        @endif
                    </strong>
                    <span class="badge {{ $statusClasses[$payment['status']] ?? 'bg-label-secondary' }}">{{ $statusLabels[$payment['status']] ?? $payment['status'] }}</span>
                </div>
                <div class="text-muted small">
                    @if ($payment['formatted_amount'])
                        <button type="button" class="copyable" data-copy="{{ $payment['formatted_amount'] }}" title="Klik untuk menyalin">{{ $payment['formatted_amount'] }}</button>
                    @else
                        -
                    @endif
                    @if ($payment['purchase_date'])
                        &middot; <button type="button" class="copyable" data-copy="{{ $payment['purchase_date'] }}" title="Klik untuk menyalin">{{ $payment['purchase_date'] }}</button>
                    @endif
                </div>
                @if ($payment['receipt_display'])
                    <div class="small">Receipt: <strong><button type="button" class="copyable" data-copy="{{ $payment['receipt_display'] }}" title="Klik untuk menyalin">{{ $payment['receipt_display'] }}</button></strong></div>
                @endif
            </div>
        @empty
            <p class="text-muted mb-0">Belum ada riwayat pembayaran.</p>
        @endforelse
    </div>
</div>
