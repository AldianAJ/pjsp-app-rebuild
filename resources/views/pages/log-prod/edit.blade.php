<form action="{{ route('log-produksi.updateHistory') }}" method="post" enctype="multipart/form-data">
    @csrf

    <div class="mb-3">
        <label for="trouble" class="form-label">Trouble</label>
        <textarea class="form-control" name="trouble" id="trouble" rows="2">{{ $data->trouble }}</textarea>
    </div>
    <input type="hidden" id="msn_trgt_id">
    <div class="mb-3">
        <label for="penanganan" class="form-label">Penanganan</label>
        <textarea class="form-control" name="penanganan" id="penanganan" rows="2">{{ $data->penanganan }}</textarea>
    </div>
    <div class="row">
        <div class="col-md-6 mb-3">
            <label for="waktu_mulai" class="form-label">Waktu Mulai</label>
            <input type="time" class="form-control" name="waktu_mulai" id="waktu_mulai" value="{{ $data->waktu_mulai }}"
                onblur="calculateTimeDifference()">
        </div>

        <div class="col-md-6 mb-3">
            <label for="waktu_selesai" class="form-label">Waktu Selesai</label>
            <input type="time" class="form-control" name="waktu_selesai" id="waktu_selesai"
                value="{{ $data->waktu_selesai }}" onblur="calculateTimeDifference()">
        </div>
    </div>
    <div class="row mb-3">
        <div class="col-md-6 mb-3">
            <label for="lost_time_text" class="form-label">Lost Time</label>
            <input type="text" class="form-control" name="lost_time_text" id="lost_time_text"
                value="{{ $data->lost_time_text }}">
        </div>
        <input type="hidden" class="form-control" name="lost_time" id="lost_time" value="{{ $data->lost_time }}">
        <div class="col-md-6">
            <label for="pic" class="form-label">PIC</label>
            <input type="text" class="form-control" name="pic" id="pic" value="{{ $data->pic }}">
        </div>
    </div>
    <div class="mb-3">
        <label for="ket" class="form-label">Keterangan</label>
        <textarea class="form-control" name="ket" id="ket" rows="2">{{ $data->ket }}</textarea>
    </div>
    <input type="hidden" name="id" id="id" value="{{ $data->id }}">
    <input type="hidden" name="msn_trgt_id" id="msn_trgt_id" value="{{ $data->msn_trgt_id }}">
    <div class="d-flex justify-content-end mt-3">
        <button type="button" class="btn btn-secondary waves-effect waves-light me-1" data-bs-dismiss="modal">
            <i class="bx bx-caret-left align-middle me-2 font-size-18"></i>Kembali
        </button>
        <button type="submit" class="btn btn-primary waves-effect waves-light" id="saveButton">
            <i class="bx bx bxs-save align-middle me-2 font-size-18"></i>Simpan
        </button>
    </div>
</form>
