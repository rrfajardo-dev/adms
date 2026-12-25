<div class="d-flex justify-content-between align-items-start gap-2 mb-2 flex-wrap">
    <div>
        @isset($checklistHeading)
            <h5 class="mb-2">{{ $checklistHeading }}</h5>
        @endisset
        <p class="dms-muted small mb-0">{{ $checklistHelp ?? 'Tick the documents applicants must upload for this position. Uncheck Include to remove a document. Mark a document as required when the application cannot be submitted without it.' }}</p>
    </div>
    <div class="d-flex gap-2">
        <button type="button" class="btn btn-outline-secondary" id="unselect-all-documents">Unselect all</button>
        <button type="button" class="btn btn-submit" id="select-all-documents">Select all</button>
    </div>
</div>
@error('documents') <div class="alert alert-danger">{{ $message }}</div> @enderror

<div class="table-responsive mb-3">
    <table class="table" id="document-checklist">
        <thead><tr><th>Include</th><th>Document</th><th>Required</th></tr></thead>
        <tbody>
        @foreach ($documentTypes as $type)
            <tr>
                <td>
                    <input type="checkbox" class="js-document-include" id="include-document-{{ $type->id }}" name="documents[{{ $type->id }}][include]" value="1" @checked(old('documents.'.$type->id.'.include', isset($selected[$type->id])))>
                </td>
                <td>
                    <label class="mb-0" for="include-document-{{ $type->id }}"><strong>{{ $type->name }}</strong></label>
                    @if ($type->description)<div class="small dms-muted">{{ $type->description }}</div>@endif
                </td>
                <td>
                    <input type="checkbox" class="js-document-required" id="required-document-{{ $type->id }}" name="documents[{{ $type->id }}][required]" value="1" @checked(old('documents.'.$type->id.'.required', in_array($type->id, $requiredIds, true)))>
                </td>
            </tr>
        @endforeach
        </tbody>
    </table>
</div>
