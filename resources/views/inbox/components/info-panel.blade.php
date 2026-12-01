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
    <li class="nav-item" role="presentation">
        <button class="nav-link" data-bs-toggle="tab" data-bs-target="#infoTabCase" type="button" role="tab">AI Case</button>
    </li>
</ul>

<div class="tab-content pt-3">
    <div class="tab-pane fade show active" id="infoTabContact" role="tabpanel">
        @if ($contactDetails === null)
            <p class="text-muted mb-0">Detail kontak tidak tersedia.</p>
        @else
            <div class="text-center mb-3">
                <span class="avatar"><span class="avatar-initial">{{ mb_strtoupper(mb_substr($contactDetails->fullName() ?: ($conversation->contact_name ?: '?'), 0, 1)) }}</span></span>
                <h3 class="h6 mt-2 mb-0">{{ $contactDetails->fullName() ?: ($conversation->contact_name ?: 'Tanpa nama') }}</h3>
                @if ($contactDetails->companyName)
                    <small class="text-muted">{{ $contactDetails->companyName }}</small>
                @endif
            </div>

            <dl class="info-list mb-0">
                @if ($contactDetails->email)
                    <dt>Email</dt><dd>{{ $contactDetails->email }}</dd>
                @endif
                @if ($contactDetails->phone)
                    <dt>Telepon</dt><dd>{{ $contactDetails->phone }}</dd>
                @endif
                @if ($addressParts !== [])
                    <dt>Alamat</dt><dd>{{ implode(', ', $addressParts) }}</dd>
                @endif
                @if ($contactDetails->timezone)
                    <dt>Zona waktu</dt><dd>{{ $contactDetails->timezone }}</dd>
                @endif
                @if ($contactDetails->source)
                    <dt>Sumber</dt><dd>{{ $contactDetails->source }}</dd>
                @endif
                @if ($contactDetails->dnd)
                    <dt>Do Not Disturb</dt><dd><span class="badge bg-label-danger">Aktif</span></dd>
                @endif
                @if ($contactDetails->tags !== [])
                    <dt>Tag</dt>
                    <dd>
                        @foreach ($contactDetails->tags as $tag)
                            <span class="badge bg-label-primary">{{ $tag }}</span>
                        @endforeach
                    </dd>
                @endif
                @foreach ($contactDetails->customFields as $field)
                    <dt>{{ $field['key'] }}</dt><dd>{{ is_scalar($field['value']) ? $field['value'] : json_encode($field['value']) }}</dd>
                @endforeach
            </dl>
        @endif
    </div>

    <div class="tab-pane fade" id="infoTabPayments" role="tabpanel">
        @forelse ($paymentHistory as $payment)
            <div class="payment-card">
                <div class="d-flex justify-content-between gap-2">
                    <strong class="text-truncate">{{ $payment['product'] ?: 'Produk tidak diketahui' }}</strong>
                    <span class="badge {{ $statusClasses[$payment['status']] ?? 'bg-label-secondary' }}">{{ $statusLabels[$payment['status']] ?? $payment['status'] }}</span>
                </div>
                <div class="text-muted small">
                    {{ $payment['formatted_amount'] ?? '-' }}
                    @if ($payment['purchase_date'])
                        &middot; {{ $payment['purchase_date'] }}
                    @endif
                </div>
                @if ($payment['receipt_display'])
                    <div class="small">Receipt: <strong>{{ $payment['receipt_display'] }}</strong></div>
                @endif
            </div>
        @empty
            <p class="text-muted mb-0">Belum ada riwayat pembayaran.</p>
        @endforelse
    </div>

    <div class="tab-pane fade" id="infoTabCase" role="tabpanel">
        <p class="text-muted mb-0">Ringkasan AI untuk percakapan ini belum tersedia.</p>
    </div>
</div>
