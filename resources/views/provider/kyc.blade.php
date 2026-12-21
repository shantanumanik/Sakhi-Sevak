@extends('layouts.app')

@section('content')
<div style="width: 100%; max-width: 100%; margin: 0 auto;">
    <div class="page-header">
        <div>
            <h1 class="page-title">KYC & Document Verification</h1>
            <p class="page-subtitle">Upload government ID and trade certifications to receive verified provider badge and customer leads</p>
        </div>
        <span class="badge badge-{{ $user->kyc_status }}">{{ ucfirst($user->kyc_status) }}</span>
    </div>

    <!-- Upload Form -->
    <div class="card" style="margin-bottom: 24px;">
        <h3 class="card-title">Upload New Document</h3>

        <form action="{{ route('provider.kyc.upload') }}" method="POST" enctype="multipart/form-data">
            @csrf

            <div class="grid-2">
                <div class="form-group">
                    <label class="form-label">Document Type</label>
                    <select name="document_type" class="form-control" required>
                        <option value="aadhaar">Aadhaar Card</option>
                        <option value="pan">PAN Card</option>
                        <option value="driving_license">Driving License</option>
                        <option value="trade_certificate">Trade / ITI Certificate</option>
                    </select>
                </div>

                <div class="form-group">
                    <label class="form-label">Document Identification No. (Optional)</label>
                    <input type="text" name="document_number" class="form-control" placeholder="e.g. 12-digit Aadhaar / PAN">
                </div>
            </div>

            <div class="form-group">
                <label class="form-label">Document File (JPG, PNG, WebP, or PDF - Max 5MB)</label>
                <input type="file" name="file" class="form-control" accept=".jpg,.jpeg,.png,.webp,.pdf" required>
            </div>

            <button type="submit" class="btn btn-primary">Upload Document for Verification</button>
        </form>
    </div>

    <!-- Uploaded Documents List -->
    <div class="card">
        <h3 class="card-title">Uploaded Verification Documents</h3>

        @if($documents->isEmpty())
            <div style="text-align: center; padding: 24px; color: var(--text-muted); font-size: 14px;">
                No documents uploaded yet. Upload your Aadhaar or PAN card above.
            </div>
        @else
            <div class="table-container">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Type</th>
                            <th>Original Filename</th>
                            <th>Status</th>
                            <th>Uploaded On</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($documents as $doc)
                            <tr>
                                <td><strong>{{ strtoupper(str_replace('_', ' ', $doc->document_type)) }}</strong></td>
                                <td style="font-size: 13px;">{{ $doc->file_name }}</td>
                                <td>
                                    <span class="badge badge-{{ $doc->status }}">{{ ucfirst($doc->status) }}</span>
                                    @if($doc->rejection_reason)
                                        <div style="font-size: 11px; color: #b91c1c; margin-top: 2px;">{{ $doc->rejection_reason }}</div>
                                    @endif
                                </td>
                                <td style="font-size: 12px; color: var(--text-muted);">{{ $doc->created_at->format('d M Y') }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</div>
@endsection
