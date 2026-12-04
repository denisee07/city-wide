{{--
    Optional camera reader for a QR code field.

    Include it next to the input it should fill:
        @include('partials.qr-scanner', ['input' => 'code', 'submit' => true])

    BarcodeDetector exists in Chrome, Edge and Android browsers only, so this
    is always an extra way in, never the only one: the text field stays usable
    and public/js/qr-scan.js says plainly when the browser cannot scan.
--}}
@php
    $qrInput = $input ?? 'code';
    $qrSubmit = (bool) ($submit ?? false);
@endphp

<div class="qr-scanner" data-qr-scanner data-input="{{ $qrInput }}" data-submit="{{ $qrSubmit ? '1' : '0' }}">
    <button type="button" class="btn btn-ghost btn-sm" data-qr-start>
        <x-icon name="camera" size="16" /> Scan with camera
    </button>

    <div class="qr-scan" data-qr-panel hidden>
        <div class="qr-view">
            <video data-qr-video playsinline muted autoplay aria-label="Camera viewfinder"></video>
            <div class="qr-frame" aria-hidden="true"></div>
        </div>
        <p class="qr-status small dim" data-qr-status>Point the camera at the QR code.</p>
        <button type="button" class="btn btn-ghost btn-sm" data-qr-stop>Stop camera</button>
    </div>
</div>
