<div class="section-title">Documents <span class="text-muted fw-normal text-lowercase">(PDF / JPG / PNG, max {{ round(\App\Services\FileUploadService::maxKb() / 1024) }} MB each)</span></div>
<div class="row g-3">
    @foreach (\App\Models\AdmissionApplication::DOCUMENT_TYPES as $type => $label)
        @continue($type === 'photo')
        <div class="col-md-4"><label class="form-label {{ $type === 'marksheet' ? 'required' : '' }}">{{ $label }}</label>
            <input type="file" name="documents[{{ $type }}]" accept=".pdf,.jpg,.jpeg,.png" class="form-control @error('documents.'.$type) is-invalid @enderror" @required($type === 'marksheet')>
            @error('documents.'.$type)<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
    @endforeach
</div>
