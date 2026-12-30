@extends('subdirektorat-inovasi.dosen.index')

<link rel="stylesheet" href="{{ asset('inovasi/forminformasidasar.css') }}">

<style>
    .form-control {
        width: 100% !important;
        padding: 0.5rem 0.75rem !important;
        font-size: 1rem !important;
        color: #212529 !important;
        background-color: #fff !important;
        border: 1px solid #ced4da !important;
        border-radius: 0.25rem !important;
        min-height: 38px !important;
    }
    .form-control:focus {
        border-color: #80bdff !important;
        box-shadow: 0 0 0 0.2rem rgba(0,123,255,.25) !important;
    }
    textarea.form-control {
        min-height: 80px !important;
    }
    .table td, .table th {
        padding: 0.75rem !important;
        border: 1px solid #dee2e6 !important;
        background-color: #fff !important;
    }
</style>

@section('content')
    <div class="head-title">
        <div class="left">
            <h1>Informasi Dasar</h1>
            <ul class="breadcrumb">
                <li>
                    <a href="#">Dashboard</a>
                </li>
                <li><i class='bx bx-chevron-right'></i></li>
                <li>
                    <a class="active" href="#">Informasi Dasar</a>
                </li>
            </ul>
        </div>
    </div>

    <div class="table-data">
        <div class="order">
            <div class="head">
                <h3>Form Informasi Dasar (Basic Information)</h3>
            </div>
           
          
           
            <form id="form-informasi-dasar" action="{{ route('subdirektorat-inovasi.dosen.katsinov-v2.form-informasi-dasar.store', $katsinov->id) }}" method="POST" enctype="multipart/form-data">
                @csrf
                <!-- Section 1: Informasi Inovator -->
                <div class="card mb-4">
                    <div class="card-header">
                        <h4>1. Informasi Inovator</h4>
                    </div>
                    <div class="card-body">
                        <!-- Subsection a -->
                        <div class="subsection mb-4">
                            <h5>a) Penangungjawab/ Pusat / Alamat Kontak/ Telp.
                                <span class="fst-italic">(Person in charge / Center for / Address / Telephone)</span>
                            </h5>
                            <div class="row mb-3">
                                <label class="col-md-3 form-label">Nama Penanggungjawab <span class="text-red-600">*</span></label>
                                <div class="col-md-9">
                                    <input type="text" class="form-control" name="pic" value="{{ old('pic', $prefill['pic'] ?? ($informasi->pic ?? '')) }}" required>
                                </div>
                            </div>
                            <div class="row mb-3">
                                <label class="col-md-3 form-label">Institusi <span class="text-red-600">*</span></label>
                                <div class="col-md-9">
                                    <input type="text" class="form-control" name="institution" value="{{ old('institution', $prefill['institution'] ?? ($informasi->institution ?? '')) }}" required>
                                </div>
                            </div>
                            <div class="row mb-3">
                                <label class="col-md-3 form-label">Alamat Kontak <span class="text-red-600">*</span></label>
                                <div class="col-md-9">
                                    <textarea class="form-control" rows="3" name="address" required>{{ old('address', $prefill['address'] ?? ($informasi->address ?? '')) }}</textarea>
                                </div>
                            </div>
                            <div class="row mb-3">
                                <label class="col-md-3 form-label">Phone <span class="text-red-600">*</span></label>
                                <div class="col-md-9">
                                    <input type="tel" class="form-control" name="phone" value="{{ old('phone', $prefill['phone'] ?? ($informasi->phone ?? '')) }}" required>
                                </div>
                            </div>
                        </div>

                        <!-- Subsection b -->
                        <div class="subsection">
                            <h5>b) Anggota Tim <span class="fst-italic">(Team Member)</span> <span class="text-muted fw-normal" style="font-size: 0.85em;">(Opsional)</span></h5>
                            <div class="table-responsive">
                                <table class="table table-bordered team-table">
                                    <thead class="table-primary">
                                        <tr>
                                            <th width="50">No.</th>
                                            <th>Nama</th>
                                            <th>Keahlian</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                    @if (is_null($informasi_team))
                                    <tr>
                                        <td>1</td>
                                        <td><input type="text" class="form-control" name="team[0][name]"></td>
                                        <td><input type="text" class="form-control" name="team[0][skill]"></td>
                                    </tr>
                                    @else
                                        @foreach ($informasi_team as $team)
                                            <tr>
                                                <td>{{ $loop->iteration }}</td>
                                                <td><input type="text" class="form-control"  name="team[{{ $loop->index }}][name]" value="{{ $team['name'] ?? '' }}"></td>
                                                <td><input type="text" class="form-control" name="team[{{ $loop->index }}][skill]" value="{{ $team['skill'] ?? '' }}"></td>
                                            </tr>
                                        @endforeach
                                    @endif
                                    </tbody>
                                </table>
                            </div>
                            <div class="d-flex justify-content-end mt-3">
                                <button type="button" class="btn btn-primary" onclick="addTeamRow()">
                                    <i class="fas fa-plus"></i> Tambah Anggota Tim
                                </button>
                            </div>
                            <div class="form-text text-muted mt-2">Catatan: row tabel anggota tim bisa ditambahkan bila diperlukan.</div>
                        </div>
                    </div>
                </div>

                <!-- Section 2: Informasi Tentang Inovasi -->
                <div class="card mb-4">
                    <div class="card-header">
                        <h4>2. Informasi Tentang Inovasi Yang Dilaksanakan</h4>
                    </div>
                    <div class="card-body">
                        <!-- Title -->
                        <div class="row mb-4">
                            <label class="col-md-3 form-label">a) Judul Inovasi: <span class="text-red-600">*</span></label>
                            <div class="col-md-9">
                                <input type="text" class="form-control" name="innovation_title" value="{{ old('innovation_title', $prefill['innovation_title'] ?? ($informasi->innovation_title ?? '')) }}" required>
                            </div>
                        </div>

                        <!-- Program Name -->
                        <div class="row mb-4">
                            <label class="col-md-3 form-label">b) Nama Program: <span class="text-red-600">*</span></label>
                            <div class="col-md-9">
                                <input type="text" class="form-control" name="innovation_name" value="{{ old('innovation_name', $prefill['innovation_name'] ?? ($informasi->innovation_name ?? '')) }}" required>
                            </div>
                        </div>

                        @php
                            $selectedType = old('innovation_type', $prefill['innovation_type'] ?? ($informasi->innovation_type ?? ''));
                            $otherTypeValue = old('innovation_type_other', $prefill['innovation_type_other'] ?? '');
                            $selectedField = old('innovation_field', $prefill['innovation_field'] ?? ($informasi->innovation_field ?? ''));
                            $otherFieldValue = old('innovation_field_other', $prefill['innovation_field_other'] ?? '');
                        @endphp

                        <!-- Innovation Type -->
                        <div class="row mb-4">
                            <label class="col-md-3 form-label">c) Jenis Inovasi: <span class="text-red-600">*</span></label>
                            <div class="col-md-9">
                                <div class="form-text mb-2 fst-italic">(pilih salah satu)</div>
                                <div class="form-check mb-2">
                                    <input class="form-check-input" type="radio" name="innovation_type" id="produk" value="produk" @checked($selectedType == 'produk') required>
                                    <label class="form-check-label" for="produk">Produk</label>
                                </div>
                                <div class="form-check mb-2">
                                    <input class="form-check-input" type="radio" name="innovation_type" id="pasar" value="pasar" @checked($selectedType == 'pasar') required>
                                    <label class="form-check-label" for="pasar">Pasar</label>
                                </div>
                                <div class="form-check mb-2">
                                    <input class="form-check-input" type="radio" name="innovation_type" id="proses" value="proses" @checked($selectedType == 'proses') required>
                                    <label class="form-check-label" for="proses">Proses</label>
                                </div>
                                <div class="form-check mb-2">
                                    <input class="form-check-input" type="radio" name="innovation_type" id="lainnya" value="lainnya" @checked($selectedType == 'lainnya') required>
                                    <label class="form-check-label" for="lainnya">Lainnya</label>
                                </div>
                                <div id="innovation-type-other-wrapper" class="mt-2" style="{{ $selectedType == 'lainnya' ? '' : 'display:none;' }}">
                                    <input type="text" class="form-control" name="innovation_type_other" id="innovation_type_other"
                                           value="{{ $otherTypeValue }}"
                                           placeholder="Sebutkan jenis inovasi lainnya..."
                                           {{ $selectedType == 'lainnya' ? 'required' : '' }}>
                                </div>
                            </div>
                        </div>

                        <!-- Innovation Field -->
                        <div class="row mb-4">
                            <label class="col-md-3 form-label">d) Bidang Inovasi: <span class="text-red-600">*</span></label>
                            <div class="col-md-9">
                                <div class="form-text mb-2 fst-italic">(pilih salah satu)</div>
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="form-check mb-2">
                                            <input class="form-check-input" type="radio" name="innovation_field" id="hankam" value="hankam" @checked($selectedField == 'hankam') required>
                                            <label class="form-check-label" for="hankam">Teknologi Hankam</label>
                                        </div>
                                        <div class="form-check mb-2">
                                            <input class="form-check-input" type="radio" name="innovation_field" id="ict" value="ict" @checked($selectedField == 'ict')>
                                            <label class="form-check-label" for="ict">ICT</label>
                                        </div>
                                        <div class="form-check mb-2">
                                            <input class="form-check-input" type="radio" name="innovation_field" id="transportasi" value="transportasi" @checked($selectedField == 'transportasi')>
                                            <label class="form-check-label" for="transportasi">Teknologi Transportasi</label>
                                        </div>
                                        <div class="form-check mb-2">
                                            <input class="form-check-input" type="radio" name="innovation_field" id="pertanian" value="pertanian" @checked($selectedField == 'pertanian')>
                                            <label class="form-check-label" for="pertanian">Teknologi Pertanian</label>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="form-check mb-2">
                                            <input class="form-check-input" type="radio" name="innovation_field" id="lingkungan" value="lingkungan" @checked($selectedField == 'lingkungan')>
                                            <label class="form-check-label" for="lingkungan">Teknologi Lingkungan</label>
                                        </div>
                                        <div class="form-check mb-2">
                                            <input class="form-check-input" type="radio" name="innovation_field" id="manufaktur" value="manufaktur" @checked($selectedField == 'manufaktur')>
                                            <label class="form-check-label" for="manufaktur">Teknologi Manufaktur</label>
                                        </div>
                                        <div class="form-check mb-2">
                                            <input class="form-check-input" type="radio" name="innovation_field" id="material" value="material" @checked($selectedField == 'material')>
                                            <label class="form-check-label" for="material">Teknologi Material</label>
                                        </div>
                                        <div class="form-check mb-2">
                                            <input class="form-check-input" type="radio" name="innovation_field" id="field-lainnya" value="lainnya" @checked($selectedField == 'lainnya')>
                                            <label class="form-check-label" for="field-lainnya">Lainnya</label>
                                        </div>
                                    </div>
                                </div>
                                <div id="innovation-field-other-wrapper" class="mt-2" style="{{ $selectedField == 'lainnya' ? '' : 'display:none;' }}">
                                    <input type="text" class="form-control" name="innovation_field_other" id="innovation_field_other"
                                           value="{{ $otherFieldValue }}"
                                           placeholder="Sebutkan bidang inovasi lainnya..."
                                           {{ $selectedField == 'lainnya' ? 'required' : '' }}>
                                </div>
                            </div>
                        </div>

                        <!-- Application and Benefits -->
                        <div class="row mb-4">
                            <label class="col-md-3 form-label">e) Aplikasi dan Manfaat Inovasi: <span class="text-red-600">*</span></label>
                            <div class="col-md-9">
                                <textarea class="form-control" rows="4" name="innovation_application" required>{{ !is_null($informasi)? $informasi->innovation_application : '' }}</textarea>
                            </div>
                        </div>

                        <!-- Program Implementation -->
                        <div class="row mb-4">
                            <label class="col-md-3 form-label">f) Pelaksanaan Program/Kegiatan: <span class="text-red-600">*</span></label>
                            <div class="col-md-9">
                                <div class="row mb-3">
                                    <div class="col-md-6">
                                        <label class="form-label">Lama program/kegiatan yang direncanakan: <span class="text-red-600">*</span></label>
                                        <div class="input-group">
                                            <input type="text" class="form-control" name="innovation_duration" value="{{ !is_null($informasi)? $informasi->innovation_duration : ''}}" required>
                                            <span class="input-group-text">tahun</span>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label">Program/kegiatan yang berjalan tahun ke-: <span class="text-red-600">*</span></label>
                                        <input type="text" class="form-control" name="innovation_year" value="{{ !is_null($informasi)? $informasi->innovation_year : ''}}" required>
                                    </div>
                                </div>
                                
                                <div class="mt-4">
                                    <label class="form-label">Sumber pendanaan:</label>
                                    <div class="table-responsive">
                                        <table class="table table-bordered funding-table">
                                            <thead class="table-primary">
                                                <tr>
                                                    <th width="50">No</th>
                                                    <th>Tahun ke-</th>
                                                    <th>Total Dana</th>
                                                    <th>Sumber Dana</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @if (is_null($informasi_program))
                                                    <tr>
                                                        <td>1</td>
                                                        <td><input type="text" class="form-control" name="program_implementation[0][year]"></td>
                                                        <td><input type="text" class="form-control" name="program_implementation[0][funds]"></td>
                                                        <td><input type="text" class="form-control" name="program_implementation[0][source]"></td>
                                                    </tr>
                                                @else
                                                @foreach ($informasi_program as $program)
                                                <tr>
                                                    <td>{{ $loop->iteration }}</td>
                                                    <td>
                                                        <input type="text" class="form-control" 
                                                               name="program_implementation[{{ $loop->index }}][year]" 
                                                               value="{{ $program['year'] ?? '' }}">
                                                    </td>
                                                    <td>
                                                        <input type="text" class="form-control" 
                                                               name="program_implementation[{{ $loop->index }}][funds]" 
                                                               value="{{ $program['funds'] ?? '' }}">
                                                    </td>
                                                    <td>
                                                        <input type="text" class="form-control" 
                                                               name="program_implementation[{{ $loop->index }}][source]" 
                                                               value="{{ $program['source'] ?? '' }}">
                                                    </td>
                                                </tr>
                                                @endforeach
                                                @endif
                                            </tbody>
                                        </table>
                                    </div>
                                    <div class="d-flex justify-content-end mt-3">
                                        <button type="button" class="btn btn-primary" onclick="addFundingRow()">
                                            <i class="fas fa-plus"></i> Tambah Sumber Dana
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Innovation Partners -->
                        <div class="row mb-4">
                            <label class="col-md-3 form-label">g) Mitra Dalam Inovasi: <span class="text-muted fw-normal" style="font-size: 0.85em;">(Opsional)</span></label>
                            <div class="col-md-9">
                                <div class="table-responsive">
                                    <table class="table table-bordered partner-table">
                                        <thead class="table-primary">
                                            <tr>
                                                <th width="50">No</th>
                                                <th>Nama Mitra (Organisasi/perseorangan)</th>
                                                <th>Alamat Mitra</th>
                                                <th>Peran Mitra Dalam Inovasi</th>
                                                <th>Status Kerjasama Dengan Mitra</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @if (is_null($informasi_partner))
                                                <tr>
                                                    <td>1</td>
                                                    <td><input type="text" class="form-control" name="innovation_partner[0][name]"></td>
                                                    <td><input type="text" class="form-control" name="innovation_partner[0][address]"></td>
                                                    <td><input type="text" class="form-control" name="innovation_partner[0][role]"></td>
                                                    <td><input type="text" class="form-control" name="innovation_partner[0][cooperation]"></td>
                                                </tr>
                                            @else
                                                @foreach ($informasi_partner as $partner)
                                                <tr>
                                                    <td>{{ $loop->iteration }}</td>
                                                    <td>
                                                        <input type="text" class="form-control" 
                                                               name="innovation_partner[{{ $loop->index }}][name]" 
                                                               value="{{ $partner['name'] ?? '' }}">
                                                    </td>
                                                    <td>
                                                        <input type="text" class="form-control" 
                                                               name="innovation_partner[{{ $loop->index }}][address]" 
                                                               value="{{ $partner['address'] ?? '' }}">
                                                    </td>
                                                    <td>
                                                        <input type="text" class="form-control" 
                                                               name="innovation_partner[{{ $loop->index }}][role]" 
                                                               value="{{ $partner['role'] ?? '' }}">
                                                    </td>
                                                    <td>
                                                        <input type="text" class="form-control" 
                                                               name="innovation_partner[{{ $loop->index }}][cooperation]" 
                                                               value="{{ $partner['cooperation'] ?? '' }}">
                                                    </td>
                                                </tr>
                                                @endforeach
                                            @endif
                                        </tbody>
                                    </table>
                                </div>
                                <div class="d-flex justify-content-end mt-3">
                                    <button type="button" class="btn btn-primary" onclick="addPartnerRow()">
                                        <i class="fas fa-plus"></i> Tambah Mitra
                                    </button>
                                </div>
                            </div>
                        </div>

                        <!-- Innovation Summary -->
                        <div class="row mb-4">
                            <label class="col-md-3 form-label">h) Ringkasan Inovasi Yang Dilaksanakan Dengan Pencapaian Yang Diharapkan: <span class="text-red-600">*</span></label>
                            <div class="col-md-9">
                                <textarea class="form-control" rows="4" name="innovation_summary" required>{{ old('innovation_summary', $prefill['innovation_summary'] ?? ($informasi->innovation_summary ?? '')) }}</textarea>
                            </div>
                        </div>

                        <!-- Innovation Novelty -->
                        <div class="row mb-4">
                            <label class="col-md-3 form-label">i) Kebaruan dan Keunggulan Inovasi:</label>
                            <div class="col-md-9">
                                <div class="mb-3">
                                    <label class="form-label">Kebaruan yang ditawarkan dari inovasi yang dilakukan: <span class="text-red-600">*</span></label>
                                    <textarea class="form-control" rows="3" name="innovation_novelty" required>{{ old('innovation_novelty', $informasi->innovation_novelty ?? '') }}</textarea>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Keunggulan yang membedakan dengan produk/jasa sejenis yang ada di pasar saat ini: <span class="text-red-600">*</span></label>
                                    <textarea class="form-control" rows="3" name="innovation_supremacy" required>{{ old('innovation_supremacy', $prefill['innovation_supremacy'] ?? ($informasi->innovation_supremacy ?? '')) }}</textarea>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Section 3: Progress Information -->
                <div class="card mb-4">
                    <div class="card-header">
                        <h4>3. Informasi Tentang Kemajuan Inovasi Yang Dilaksanakan</h4>
                    </div>
                    <div class="card-body">
                        <!-- Technology Development -->
                         <h5 class="mb-3">A) Pengembangan Teknologi</h5>
                            <div class="table-responsive">
                                <table class="table table-bordered progress-table">
                                    <thead class="table-primary">
                                        <tr>
                                            <th>No</th>
                                            <th>Uraian</th>
                                            <th>Belum/Sudah Tercapai*)</th>
                                            <th>Keterangan</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                    
                                        <tr>
                                            <td>1</td>
                                            <td>Pengembangan prinsip dasar / Ide teknologi (misal: berupa tulisan, makalah menyangkut sifat dasar suatu teknologi)</td>
                                            <td>
                                                <select class="form-control" name="information_tech[0][status]">
                                                    <option value="belum" @if (!isset($informasi_tech[0]) || $informasi_tech[0]['status'] == 'belum') selected @endif>Belum</option>
                                                    <option value="sudah" @if (isset($informasi_tech[0]) && $informasi_tech[0]['status'] == 'sudah') selected @endif>Sudah</option>
                                                </select>
                                            </td>
                                            <td><input type="text" class="form-control" name="information_tech[0][explanation]" value="{{ isset($informasi_tech[0]) ? ($informasi_tech[0]['explanation'] ?? '') : '' }}"></td>
                                        </tr>
                                        <tr>
                                            <td>2</td>
                                            <td>Formulasi Konsep dan/ atau aplikasi teknologi</td>
                                            <td>
                                                <select class="form-control" name="information_tech[][status]">
                                                    <option value="belum" @if (!isset($informasi_tech[1]) || $informasi_tech[1]['status'] == 'belum') selected @endif>Belum</option>
                                                    <option value="sudah" @if (isset($informasi_tech[1]) && $informasi_tech[1]['status'] == 'sudah') selected @endif>Sudah</option>
                                                </select>
                                            </td>
                                            <td><input type="text" class="form-control" name="information_tech[1][explanation]" value="{{ isset($informasi_tech[1]) ? ($informasi_tech[1]['explanation'] ?? '') : '' }}"></td>
                                        </tr>
                                        <tr>
                                            <td>3</td>
                                            <td>Pembuatan prototipe</td>
                                            <td>
                                                <select class="form-control" name="information_tech[][status]">
                                                    <option value="belum" @if (!isset($informasi_tech[2]) || $informasi_tech[2]['status'] == 'belum') selected @endif>Belum</option>
                                                    <option value="sudah" @if (isset($informasi_tech[2]) && $informasi_tech[2]['status'] == 'sudah') selected @endif>Sudah</option>
                                                </select>
                                            </td>
                                            <td><input type="text" class="form-control" name="information_tech[2][explanation]" value="{{ isset($informasi_tech[2]) ? ($informasi_tech[2]['explanation'] ?? '') : '' }}"></td>
                                        </tr>
                                        <tr>
                                            <td>4</td>
                                            <td>Hasil uji Prototipe dapat berfungsi baik</td>
                                            <td>
                                                <select class="form-control" name="information_tech[][status]">
                                                    <option value="belum" @if (!isset($informasi_tech[3]) || $informasi_tech[3]['status'] == 'belum') selected @endif>Belum</option>
                                                    <option value="sudah" @if (isset($informasi_tech[3]) && $informasi_tech[3]['status'] == 'sudah') selected @endif>Sudah</option>
                                                </select>
                                            </td>
                                            <td><input type="text" class="form-control" name="information_tech[3][explanation]" value="{{ isset($informasi_tech[3]) ? ($informasi_tech[3]['explanation'] ?? '') : '' }}"></td>
                                        </tr>
                                        <tr>
                                            <td>5</td>
                                            <td>Percobaan fungsi utama prototipe dalam lingkungan yang relevan (simulasi)</td>
                                            <td>
                                                <select class="form-control" name="information_tech[][status]">
                                                    <option value="belum" @if (!isset($informasi_tech[4]) || $informasi_tech[4]['status'] == 'belum') selected @endif>Belum</option>
                                                    <option value="sudah" @if (isset($informasi_tech[4]) && $informasi_tech[4]['status'] == 'sudah') selected @endif>Sudah</option>
                                                </select>
                                            </td>
                                            <td><input type="text" class="form-control" name="information_tech[4][explanation]" value="{{ isset($informasi_tech[4]) ? ($informasi_tech[4]['explanation'] ?? '') : '' }}"></td>
                                        </tr>
                                        <tr>
                                            <td>6</td>
                                            <td>Validasi prototipe pada lingkungan yang relevan (simulasi)</td>
                                            <td>
                                                <select class="form-control" name="information_tech[][status]">
                                                    <option value="belum" @if (!isset($informasi_tech[5]) || $informasi_tech[5]['status'] == 'belum') selected @endif>Belum</option>
                                                    <option value="sudah" @if (isset($informasi_tech[5]) && $informasi_tech[5]['status'] == 'sudah') selected @endif>Sudah</option>
                                                </select>
                                            </td>
                                            <td><input type="text" class="form-control" name="information_tech[5][explanation]" value="{{ isset($informasi_tech[5]) ? ($informasi_tech[5]['explanation'] ?? '') : '' }}"></td>
                                        </tr>
                                        <tr>
                                            <td>7</td>
                                            <td>Validasi prototipe pada lingkungan yang sebenarnya</td>
                                            <td>
                                                <select class="form-control" name="information_tech[][status]">
                                                    <option value="belum" @if (!isset($informasi_tech[6]) || $informasi_tech[6]['status'] == 'belum') selected @endif>Belum</option>
                                                    <option value="sudah" @if (isset($informasi_tech[6]) && $informasi_tech[6]['status'] == 'sudah') selected @endif>Sudah</option>
                                                </select>
                                            </td>
                                            <td><input type="text" class="form-control" name="information_tech[6][explanation]" value="{{ isset($informasi_tech[6]) ? ($informasi_tech[6]['explanation'] ?? '') : '' }}"></td>
                                        </tr>
                                        <tr>
                                            <td>8</td>
                                            <td>Ujicoba/ demonstrasi prototipe pada lingkungan yg relevan</td>
                                            <td>
                                                <select class="form-control" name="information_tech[][status]">
                                                    <option value="belum" @if (!isset($informasi_tech[7]) || $informasi_tech[7]['status'] == 'belum') selected @endif>Belum</option>
                                                    <option value="sudah" @if (isset($informasi_tech[7]) && $informasi_tech[7]['status'] == 'sudah') selected @endif>Sudah</option>
                                                </select>
                                            </td>
                                            <td><input type="text" class="form-control" name="information_tech[7][explanation]" value="{{ isset($informasi_tech[7]) ? ($informasi_tech[7]['explanation'] ?? '') : '' }}"></td>
                                        </tr>
                                        <tr>
                                            <td>9</td>
                                            <td>Ujicoba/ demonstrasi prototipe pada lingkungan yg sebenarnya</td>
                                            <td>
                                                <select class="form-control" name="information_tech[][status]">
                                                    <option value="belum" @if (!isset($informasi_tech[8]) || $informasi_tech[8]['status'] == 'belum') selected @endif>Belum</option>
                                                    <option value="sudah" @if (isset($informasi_tech[8]) && $informasi_tech[8]['status'] == 'sudah') selected @endif>Sudah</option>
                                                </select>
                                            </td>
                                            <td><input type="text" class="form-control" name="information_tech[8][explanation]" value="{{ isset($informasi_tech[8]) ? ($informasi_tech[8]['explanation'] ?? '') : '' }}"></td>
                                        </tr>
                                        <tr>
                                            <td>10</td>
                                            <td>Telah dimanfaatkan sesuai fungsi yang dirancang / telah teruji / proven</td>
                                            <td>
                                                <select class="form-control" name="information_tech[][status]">
                                                    <option value="belum" @if (!isset($informasi_tech[9]) || $informasi_tech[9]['status'] == 'belum') selected @endif>Belum</option>
                                                    <option value="sudah" @if (isset($informasi_tech[9]) && $informasi_tech[9]['status'] == 'sudah') selected @endif>Sudah</option>
                                                </select>
                                            </td>
                                            <td><input type="text" class="form-control" name="information_tech[9][explanation]" value="{{ isset($informasi_tech[9]) ? ($informasi_tech[9]['explanation'] ?? '') : '' }}"></td>
                                        </tr>
                                        <!-- ... More tech rows would continue here ... -->
                                    </tbody>
                                </table>
                            </div>
                            <div class="form-text text-muted mt-2">*) pilih salah satu</div>
                        </div>
                        <!-- Market Evolution -->
                        <div class="subsection">
                            <h5 class="mb-3">B) Evolusi Pasar</h5>
                            <div class="table-responsive">
                                <table class="table table-bordered progress-table">
                                    <thead class="table-primary">
                                        <tr>
                                            <th>No</th>
                                            <th>Uraian</th>
                                            <th>Belum/Sudah Tercapai*)</th>
                                            <th>Keterangan</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <tr>
                                            <td>1</td>
                                            <td>Kebutuhan dan permintaan pelanggan teramati</td>
                                            <td>
                                                <select class="form-control" name="information_market[0][status]">
                                                    <option value="belum" @if(!isset($informasi_market[0]) || $informasi_market[0]['status'] == 'belum') selected @endif>Belum</option>
                                                    <option value="sudah" @if(isset($informasi_market[0]) && $informasi_market[0]['status'] == 'sudah') selected @endif>Sudah</option>
                                                </select>
                                            </td>
                                            <td><input type="text" class="form-control" name="information_market[0][explanation]" value="{{ isset($informasi_market[0]) ? ($informasi_market[0]['explanation'] ?? '') : '' }}"></td>
                                        </tr>
                                        <tr>
                                <td>2</td>
                                <td>Pelanggan akhir teridentifikasi</td>
                                <td>
                                    <select class="form-control" name="information_market[1][status]">
                                        <option value="belum" @if(!isset($informasi_market[1]) || $informasi_market[1]['status'] == 'belum') selected @endif>Belum</option>
                                        <option value="sudah" @if(isset($informasi_market[1]) && $informasi_market[1]['status'] == 'sudah') selected @endif>Sudah</option>
                                    </select>
                                </td>
                                <td><input type="text" class="form-control" name="information_market[1][explanation]" value="{{ isset($informasi_market[1]) ? ($informasi_market[1]['explanation'] ?? '') : '' }}"></td>
                            </tr>
                            <tr>
                                <td>3</td>
                                <td>Telah dikeluarkan rencana luncuran pasar secara rinci</td>
                                <td>
                                    <select class="form-control" name="information_market[][status] required>
                                        <option value="">Pilih status</option>
                                        <option value="belum" @if(isset($informasi_market[2]) && $informasi_market[2]['status'] == 'belum') selected @endif>Belum</option>
                                        <option value="sudah" @if(isset($informasi_market[2]) && $informasi_market[2]['status'] == 'sudah') selected @endif>Sudah</option>
                                    </select>
                                </td>
                                <td><input type="text" class="form-control" name="information_market[2][explanation]" value="{{ isset($informasi_market[2]) ? ($informasi_market[2]['explanation'] ?? '') : '' }}"></td>
                            </tr>
                            <tr>
                                <td>4</td>
                                <td>Kebutuhan khusus dan keperluan pelanggan telah diketahui</td>
                                <td>
                                    <select class="form-control" name="information_market[][status] required>
                                        <option value="">Pilih status</option>
                                        <option value="belum" @if(isset($informasi_market[3]) && $informasi_market[3]['status'] == 'belum') selected @endif>Belum</option>
                                        <option value="sudah" @if(isset($informasi_market[3]) && $informasi_market[3]['status'] == 'sudah') selected @endif>Sudah</option>
                                    </select>
                                </td>
                                <td><input type="text" class="form-control" name="information_market[3][explanation]" value="{{ isset($informasi_market[3]) ? ($informasi_market[3]['explanation'] ?? '') : '' }}"></td>
                            </tr>
                            <tr>
                                <td>5</td>
                                <td>Segmen, ukuran dan pangsa pasar telah diprediksi</td>
                                <td>
                                    <select class="form-control" name="information_market[][status] required>
                                        <option value="">Pilih status</option>
                                        <option value="belum" @if(isset($informasi_market[4]) && $informasi_market[4]['status'] == 'belum') selected @endif>Belum</option>
                                        <option value="sudah" @if(isset($informasi_market[4]) && $informasi_market[4]['status'] == 'sudah') selected @endif>Sudah</option>
                                    </select>
                                </td>
                                <td><input type="text" class="form-control" name="information_market[4][explanation]" value="{{ isset($informasi_market[4]) ? ($informasi_market[4]['explanation'] ?? '') : '' }}"></td>
                            </tr>
                            <tr>
                                <td>6</td>
                                <td>Telah dikeluarkan harga dan luncuran produk</td>
                                <td>
                                    <select class="form-control" name="information_market[][status] required>
                                        <option value="">Pilih status</option>
                                        <option value="belum" @if(isset($informasi_market[5]) && $informasi_market[5]['status'] == 'belum') selected @endif>Belum</option>
                                        <option value="sudah" @if(isset($informasi_market[5]) && $informasi_market[5]['status'] == 'sudah') selected @endif>Sudah</option>
                                    </select>
                                </td>
                                <td><input type="text" class="form-control" name="information_market[5][explanation]" value="{{ isset($informasi_market[5]) ? ($informasi_market[5]['explanation'] ?? '') : '' }}"></td>
                            </tr>
                            <tr>
                                <td>7</td>
                                <td>Posisioning pasar</td>
                                <td>
                                    <select class="form-control" name="information_market[][status] required>
                                        <option value="">Pilih status</option>
                                        <option value="belum" @if(isset($informasi_market[6]) && $informasi_market[6]['status'] == 'belum') selected @endif>Belum</option>
                                        <option value="sudah" @if(isset($informasi_market[6]) && $informasi_market[6]['status'] == 'sudah') selected @endif>Sudah</option>
                                    </select>
                                </td>
                                <td><input type="text" class="form-control" name="information_market[6][explanation]" value="{{ isset($informasi_market[6]) ? ($informasi_market[6]['explanation'] ?? '') : '' }}"></td>
                            </tr>
                            <tr>
                                <td>8</td>
                                <td>Model bisnis ditetapkan</td>
                                <td>
                                    <select class="form-control" name="information_market[][status] required>
                                        <option value="">Pilih status</option>
                                        <option value="belum" @if(isset($informasi_market[7]) && $informasi_market[7]['status'] == 'belum') selected @endif>Belum</option>
                                        <option value="sudah" @if(isset($informasi_market[7]) && $informasi_market[7]['status'] == 'sudah') selected @endif>Sudah</option>
                                    </select>
                                </td>
                                <td><input type="text" class="form-control" name="information_market[7][explanation]" value="{{ isset($informasi_market[7]) ? ($informasi_market[7]['explanation'] ?? '') : '' }}"></td>
                            </tr>
                            <tr>
                                <td>9</td>
                                <td>Pemasaran ditekankan pada pengenalan dengan baik para pelanggannya</td>
                                <td>
                                    <select class="form-control" name="information_market[][status] required>
                                        <option value="">Pilih status</option>
                                        <option value="belum" @if(isset($informasi_market[8]) && $informasi_market[8]['status'] == 'belum') selected @endif>Belum</option>
                                        <option value="sudah" @if(isset($informasi_market[8]) && $informasi_market[8]['status'] == 'sudah') selected @endif>Sudah</option>
                                    </select>
                                </td>
                                <td><input type="text" class="form-control" name="information_market[8][explanation]" value="{{ isset($informasi_market[8]) ? ($informasi_market[8]['explanation'] ?? '') : '' }}"></td>
                            </tr>
                            <tr>
                                <td>10</td>
                                <td>Pesaing diidentifikasi dengan baik</td>
                                <td>
                                    <select class="form-control" name="information_market[][status] required>
                                        <option value="">Pilih status</option>
                                        <option value="belum" @if(isset($informasi_market[9]) && $informasi_market[9]['status'] == 'belum') selected @endif>Belum</option>
                                        <option value="sudah" @if(isset($informasi_market[9]) && $informasi_market[9]['status'] == 'sudah') selected @endif>Sudah</option>
                                    </select>
                                </td>
                                <td><input type="text" class="form-control" name="information_market[9][explanation]" value="{{ isset($informasi_market[9]) ? ($informasi_market[9]['explanation'] ?? '') : '' }}"></td>
                            </tr>
                            <tr>
                                <td>11</td>
                                <td>Menggunakan kemitraan untuk memasuki pasar</td>
                                <td>
                                    <select class="form-control" name="information_market[][status] required>
                                        <option value="">Pilih status</option>
                                        <option value="belum" @if(isset($informasi_market[10]) && $informasi_market[10]['status'] == 'belum') selected @endif>Belum</option>
                                        <option value="sudah" @if(isset($informasi_market[10]) && $informasi_market[10]['status'] == 'sudah') selected @endif>Sudah</option>
                                    </select>
                                </td>
                                <td><input type="text" class="form-control" name="information_market[10][explanation]" value="{{ isset($informasi_market[10]) ? ($informasi_market[10]['explanation'] ?? '') : '' }}"></td>
                            </tr>
                            <tr>
                                <td>12</td>
                                <td>Diferensiasi produk</td>
                                <td>
                                    <select class="form-control" name="information_market[][status] required>
                                        <option value="">Pilih status</option>
                                        <option value="belum" @if(isset($informasi_market[11]) &&$informasi_market[11]['status'] == 'belum') selected @endif>Belum</option>
                                        <option value="sudah" @if(isset($informasi_market[11]) &&$informasi_market[11]['status'] == 'sudah') selected @endif>Sudah</option>
                                    </select>
                                </td>
                                <td><input type="text" class="form-control" name="information_market[11][explanation]" value="{{ isset($informasi_market[11]) ? ($informasi_market[11]['explanation'] ?? '') : '' }}"></td>
                            </tr>
                            <tr>
                                <td>13</td>
                                <td>Menyediakan pelayanan dan solusi</td>
                                <td>
                                    <select class="form-control" name="information_market[][status] required>
                                        <option value="">Pilih status</option>
                                        <option value="belum" @if(isset($informasi_market[12]) &&$informasi_market[12]['status'] == 'belum') selected @endif>Belum</option>
                                        <option value="sudah" @if(isset($informasi_market[12]) &&$informasi_market[12]['status'] == 'sudah') selected @endif>Sudah</option>
                                    </select>
                                </td>
                                <td><input type="text" class="form-control" name="information_market[12][explanation]" value="{{ isset($informasi_market[12]) ? ($informasi_market[12]['explanation'] ?? '') : '' }}"></td>
                            </tr>
                            <tr>
                                <td>14</td>
                                <td>Dilakukan review secara periodik</td>
                                <td>
                                    <select class="form-control" name="information_market[][status] required>
                                        <option value="">Pilih status</option>
                                        <option value="belum" @if(isset($informasi_market[13]) &&$informasi_market[13]['status'] == 'belum') selected @endif>Belum</option>
                                        <option value="sudah" @if(isset($informasi_market[13]) &&$informasi_market[13]['status'] == 'sudah') selected @endif>Sudah</option>
                                    </select>
                                </td>
                                <td><input type="text" class="form-control" name="information_market[13][explanation]" value="{{ isset($informasi_market[13]) ? ($informasi_market[13]['explanation'] ?? '') : '' }}"></td>
                            </tr>
                            <tr>
                                <td>15</td>
                                <td>Penyempurnaan model bisnis</td>
                                <td>
                                    <select class="form-control" name="information_market[][status] required>
                                        <option value="">Pilih status</option>
                                        <option value="belum" @if(isset($informasi_market[14]) &&$informasi_market[14]['status'] == 'belum') selected @endif>Belum</option>
                                        <option value="sudah" @if(isset($informasi_market[14]) &&$informasi_market[14]['status'] == 'sudah') selected @endif>Sudah</option>
                                    </select>
                                </td>
                                <td><input type="text" class="form-control" name="information_market[14][explanation]" value="{{ isset($informasi_market[14]) ? ($informasi_market[14]['explanation'] ?? '') : '' }}"></td>
                            </tr>
                            <tr>
                                <td>16</td>
                                <td>Menggunakan kemitraan untuk berkompetisi</td>
                                <td>
                                    <select class="form-control" name="information_market[][status] required>
                                        <option value="">Pilih status</option>
                                        <option value="belum" @if(isset($informasi_market[15]) &&$informasi_market[15]['status'] == 'belum') selected @endif>Belum</option>
                                        <option value="sudah" @if(isset($informasi_market[15]) &&$informasi_market[15]['status'] == 'sudah') selected @endif>Sudah</option>
                                    </select>
                                </td>
                                <td><input type="text" class="form-control" name="information_market[15][explanation]" value="{{ isset($informasi_market[15]) ? ($informasi_market[15]['explanation'] ?? '') : '' }}"></td>
                            </tr>
                            <tr>
                                <td>17</td>
                                <td>Penurunan pasar telah dikonfirmasi</td>
                                <td>
                                    <select class="form-control" name="information_market[][status] required>
                                        <option value="">Pilih status</option>
                                        <option value="belum" @if(isset($informasi_market[16]) &&$informasi_market[16]['status'] == 'belum') selected @endif>Belum</option>
                                        <option value="sudah" @if(isset($informasi_market[16]) &&$informasi_market[16]['status'] == 'sudah') selected @endif>Sudah</option>
                                    </select>
                                </td>
                                <td><input type="text" class="form-control" name="information_market[16][explanation]" value="{{ isset($informasi_market[16]) ? ($informasi_market[16]['explanation'] ?? '') : '' }}"></td>
                            </tr>
                            <tr>
                                <td>18</td>
                                <td>Riset pasar untuk persetujuan inovasi ulang (sebagai <i>incremental innovation</i>)
                                    atau meninggalkannya menuju pengembangan teknologi yang lebih maju (sebagai
                                    <i>breakthrough innovation</i>)
                                </td>
                                <td>
                                    <select class="form-control" name="information_market[][status] required>
                                        <option value="">Pilih status</option>
                                        <option value="belum" @if(isset($informasi_market[17]) &&$informasi_market[17]['status'] == 'belum') selected @endif>Belum</option>
                                        <option value="sudah" @if(isset($informasi_market[17]) &&$informasi_market[17]['status'] == 'sudah') selected @endif>Sudah</option>
                                    </select>
                                </td>
                                <td><input type="text" class="form-control" name="information_market[17][explanation]" value="{{ isset($informasi_market[17]) ? ($informasi_market[17]['explanation'] ?? '') : '' }}"></td>
                            </tr>
                            <tr>
                                <td>19</td>
                                <td>Review permintaan pasar</td>
                                <td>
                                    <select class="form-control" name="information_market[][status] required>
                                        <option value="">Pilih status</option>
                                        <option value="belum" @if(isset($informasi_market[18]) &&$informasi_market[18]['status'] == 'belum') selected @endif>Belum</option>
                                        <option value="sudah" @if(isset($informasi_market[18]) &&$informasi_market[18]['status'] == 'sudah') selected @endif>Sudah</option>
                                    </select>
                                </td>
                                <td><input type="text" class="form-control" name="information_market[18][explanation]" value="{{ isset($informasi_market[18]) ? ($informasi_market[18]['explanation'] ?? '') : '' }}"></td>
                            </tr>
                            <tr>
                                <td>20</td>
                                <td>Identifikasi peluang tumbuhnya pasar atau ekspansi pasar baru</td>
                                <td>
                                    <select class="form-control" name="information_market[][status] required>
                                        <option value="">Pilih status</option>
                                        <option value="belum" @if(isset($informasi_market[19]) &&$informasi_market[19]['status'] == 'belum') selected @endif>Belum</option>
                                        <option value="sudah" @if(isset($informasi_market[19]) &&$informasi_market[19]['status'] == 'sudah') selected @endif>Sudah</option>
                                    </select>
                                </td>
                                <td><input type="text" class="form-control" name="information_market[19][explanation]" value="{{ isset($informasi_market[19]) ? ($informasi_market[19]['explanation'] ?? '') : '' }}"></td>
                            </tr>
                                    </tbody>
                                </table>
                            </div>
                            <div class="form-text text-muted mt-2">*) pilih salah satu</div>
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </div>
    
    {{-- Floating Action Buttons --}}
    <div class="fixed bottom-6 right-6 flex gap-3 z-50">
        <button type="button" onclick="handleDraftSubmit()" 
                class="inline-flex items-center px-5 py-2.5 border border-transparent text-sm font-medium rounded-lg shadow-lg text-white bg-yellow-500 hover:bg-yellow-600 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-yellow-400 transition-all hover:scale-105">
            <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-3m-1 4l-3 3m0 0l-3-3m3 3V4"/>
            </svg>
            Simpan Draft
        </button>
        
        <button type="button" onclick="handleFinalSubmit()"
                class="inline-flex items-center px-5 py-2.5 border border-transparent text-sm font-medium rounded-lg shadow-lg text-white bg-blue-600 hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500 transition-all hover:scale-105">
            <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
            </svg>
            Simpan & Selesai
        </button>
    </div>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/js/all.min.js"></script>
    <script>
        // Validation handlers
        function handleDraftSubmit() {
            const form = document.getElementById('form-informasi-dasar');
            const emptyFields = [];
            
            // Check all required fields
            const requiredFields = form.querySelectorAll('[required]');
            requiredFields.forEach(field => {
                if (!field.value.trim()) {
                    // Get label or name for the field
                    const label = field.closest('.row')?.querySelector('label')?.textContent || 
                                  field.closest('.subsection')?.querySelector('h5')?.textContent ||
                                  field.name;
                    emptyFields.push(label.trim());
                }
            });
            
            // Show alert if there are empty required fields
            if (emptyFields.length > 0) {
                const uniqueFields = [...new Set(emptyFields)].slice(0, 5); // Show max 5
                const message = `Perhatian: Ada ${emptyFields.length} field wajib yang belum diisi.\n\nContoh:\n- ${uniqueFields.join('\n- ')}\n\nData akan tetap disimpan sebagai draft.`;
                alert(message);
            }
            
            // Remove required attribute temporarily to allow submit
            requiredFields.forEach(field => {
                field.removeAttribute('required');
                field.setAttribute('data-was-required', 'true');
            });
            
            // Add hidden input for draft flag
            const draftInput = document.createElement('input');
            draftInput.type = 'hidden';
            draftInput.name = 'save_as_draft';
            draftInput.value = '1';
            form.appendChild(draftInput);
            
            // Submit form
            form.submit();
        }
        
        function handleFinalSubmit() {
            const form = document.getElementById('form-informasi-dasar');
            
            // Restore required attributes if they were removed
            const wasRequired = form.querySelectorAll('[data-was-required]');
            wasRequired.forEach(field => {
                field.setAttribute('required', 'required');
                field.removeAttribute('data-was-required');
            });
            
            // Check HTML5 validation
            if (!form.checkValidity()) {
                form.reportValidity();
                return false;
            }
            
            // Submit form
            form.submit();
        }
        function addTeamRow() {
            const tbody = document.querySelector('.team-table tbody');
            const rowCount = tbody.rows.length;
            const newRow = document.createElement('tr');

            // Membuat cell untuk nomor
            const numberCell = document.createElement('td');
            numberCell.textContent = rowCount + 1;

            // Membuat cell untuk nama<div class="subsection mb-4">

            const nameCell = document.createElement('td');
            const nameInput = document.createElement('input');
            nameInput.type = 'text';
            nameInput.className = 'form-control';
            nameInput.name = `team[${rowCount}][name]`;
            nameCell.appendChild(nameInput);

            // Membuat cell untuk keahlian
            const skillCell = document.createElement('td');
            const skillInput = document.createElement('input');
            skillInput.type = 'text';
            skillInput.className = 'form-control';
            skillInput.name = `team[${rowCount}][skill]`;
            skillCell.appendChild(skillInput);

            // Menambahkan semua cell ke row
            newRow.appendChild(numberCell);
            newRow.appendChild(nameCell);
            newRow.appendChild(skillCell);

            // Menambahkan row ke tbody
            tbody.appendChild(newRow);
        }

        function addFundingRow() {
            const tbody = document.querySelector('.funding-table tbody');
            const rowCount = tbody.rows.length;
            const newRow = document.createElement('tr');

            // Nomor
            const numberCell = document.createElement('td');
            numberCell.textContent = rowCount + 1;

            // Tahun ke-
            const yearCell = document.createElement('td');
            const yearInput = document.createElement('input');
            yearInput.type = 'text';
            yearInput.className = 'form-control';
            yearInput.name = `program_implementation[${rowCount}][year]`;
            yearCell.appendChild(yearInput);

            // Total Dana
            const fundsCell = document.createElement('td');
            const fundsInput = document.createElement('input');
            fundsInput.type = 'text';
            fundsInput.className = 'form-control';
            fundsInput.name = `program_implementation[${rowCount}][funds]`;
            fundsCell.appendChild(fundsInput);

            // Sumber Dana
            const sourceCell = document.createElement('td');
            const sourceInput = document.createElement('input');
            sourceInput.type = 'text';
            sourceInput.className = 'form-control';
            sourceInput.name = `program_implementation[${rowCount}][source]`;
            sourceCell.appendChild(sourceInput);

            // Menambahkan semua cell ke row
            newRow.appendChild(numberCell);
            newRow.appendChild(yearCell);
            newRow.appendChild(fundsCell);
            newRow.appendChild(sourceCell);

            // Menambahkan row ke tbody
            tbody.appendChild(newRow);
        }

        function addPartnerRow() {
            const tbody = document.querySelector('.partner-table tbody');
            const rowCount = tbody.rows.length;
            const newRow = document.createElement('tr');

            // Nomor
            const numberCell = document.createElement('td');
            numberCell.textContent = rowCount + 1;

            // Nama Mitra
            const nameCell = document.createElement('td');
            const nameInput = document.createElement('input');
            nameInput.type = 'text';
            nameInput.className = 'form-control';
            nameInput.name = `innovation_partner[${rowCount}][name]`;
            nameCell.appendChild(nameInput);

            // Alamat Mitra
            const addressCell = document.createElement('td');
            const addressInput = document.createElement('input');
            addressInput.type = 'text';
            addressInput.className = 'form-control';
            addressInput.name = `innovation_partner[${rowCount}][address]`;
            addressCell.appendChild(addressInput);

            // Peran Mitra
            const roleCell = document.createElement('td');
            const roleInput = document.createElement('input');
            roleInput.type = 'text';
            roleInput.className = 'form-control';
            roleInput.name = `innovation_partner[${rowCount}][role]`;
            roleCell.appendChild(roleInput);

            // Status Kerjasama
            const cooperationCell = document.createElement('td');
            const cooperationInput = document.createElement('input');
            cooperationInput.type = 'text';
            cooperationInput.className = 'form-control';
            cooperationInput.name = `innovation_partner[${rowCount}][cooperation]`;
            cooperationCell.appendChild(cooperationInput);

            // Menambahkan semua cell ke row
            newRow.appendChild(numberCell);
            newRow.appendChild(nameCell);
            newRow.appendChild(addressCell);
            newRow.appendChild(roleCell);
            newRow.appendChild(cooperationCell);

            // Menambahkan row ke tbody
            tbody.appendChild(newRow);
        }

        // Toggle input text untuk opsi "Lainnya" pada Jenis Inovasi & Bidang Inovasi
        function setupOtherOption(radioName, wrapperId, inputId) {
            const radios = document.querySelectorAll(`input[name="${radioName}"]`);
            const wrapper = document.getElementById(wrapperId);
            const input = document.getElementById(inputId);
            if (!radios.length || !wrapper || !input) return;

            const updateVisibility = () => {
                const selected = document.querySelector(`input[name="${radioName}"]:checked`);
                const isOther = selected && selected.value === 'lainnya';
                wrapper.style.display = isOther ? '' : 'none';
                if (isOther) {
                    input.setAttribute('required', 'required');
                } else {
                    input.removeAttribute('required');
                    input.removeAttribute('data-was-required');
                }
            };

            radios.forEach(radio => radio.addEventListener('change', updateVisibility));
            updateVisibility();
        }

        document.addEventListener('DOMContentLoaded', function() {
            setupOtherOption('innovation_type', 'innovation-type-other-wrapper', 'innovation_type_other');
            setupOtherOption('innovation_field', 'innovation-field-other-wrapper', 'innovation_field_other');
        });
    </script>


@endsection


