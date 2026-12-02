<?php

namespace App\Http\Controllers\Pemeringkatan\Admin;

use App\Http\Controllers\Controller;

use Illuminate\Http\Request;
use App\Http\Requests\StoreRespondenRequest;
use App\Http\Requests\UpdateRespondenRequest;
use App\Models\User;
use App\Imports\RespondenImport;
use Maatwebsite\Excel\Facades\Excel;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Mail;
use App\Mail\RespondenInvitationMail;
use Illuminate\Validation\Rule;
use App\Models\Responden;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class AdminRespondenController extends Controller
{
    private function getUserFacultyInfo(User $user)
    {
        $userFaculty = null;
        if ($user->role === 'fakultas') {
            $userFaculty = strtolower($user->name);
        } elseif ($user->role === 'prodi') {
            $parts = explode('-', $user->name, 2);
            if (count($parts) === 2) {
                $userFaculty = strtolower($parts[0]);
            } else {
                Log::warning('Responden: Unexpected name format for prodi user: ' . $user->name, ['user_id' => $user->id]);
                $userFaculty = strtolower($user->name);
            }
        }
        return ['faculty_code' => $userFaculty];
    }

    public function index(Request $request)
    {
        $user = Auth::user();
        $role = $user->role;
        $userInfo = $this->getUserFacultyInfo($user);


        $sort = $request->get('sort', 'fullname');
        $direction = $request->get('direction', 'asc');


        $perPage = $request->input('per_page', 10);
        if (!in_array($perPage, [10, 50, 100, 2000])) {
            $perPage = 10;
        }


        $allowedSorts = ['title', 'fullname', 'jabatan', 'instansi', 'email', 'phone_responden', 'nama_dosen_pengusul', 'phone_dosen', 'fakultas', 'category', 'status', 'created_at'];
        if (!in_array($sort, $allowedSorts)) {
            $sort = 'fullname';
        }
        $direction = in_array(strtolower($direction), ['asc', 'desc']) ? $direction : 'asc';

        $query = Responden::query()->with('user');
        if ($role === 'prodi') {
            $query->where('user_id', $user->id);
        } elseif ($role === 'fakultas') {
            $facultyCode = $userInfo['faculty_code'];
            if ($facultyCode) {
                $prodiUserIds = User::where('role', 'prodi')
                    ->where('name', 'like', $facultyCode . '-%')
                    ->pluck('id');
                $allUserIds = $prodiUserIds->push($user->id)->all();
                $query->whereIn('user_id', $allUserIds);
            } else {
                Log::warning('Tidak dapat menemukan kode fakultas untuk user: ' . $user->name, ['user_id' => $user->id]);
                $query->where('user_id', $user->id);
            }
        }
        if ($request->filled('search')) {
            $searchTerm = $request->search;
            $query->where(function ($q) use ($searchTerm) {
                $q->where('fullname', 'like', "%{$searchTerm}%")
                    ->orWhere('email', 'like', "%{$searchTerm}%")
                    ->orWhere('instansi', 'like', "%{$searchTerm}%")
                    ->orWhere('jabatan', 'like', "%{$searchTerm}%")
                    ->orWhere('fakultas', 'like', "%{$searchTerm}%")
                    ->orWhere('category', 'like', "%{$searchTerm}%")
                    ->orWhere('nama_dosen_pengusul', 'like', "%{$searchTerm}%");
            });
        }
        
        if ($request->filled('kategori')) {
            $category = $request->kategori;
            if ($category === 'employer' || $category === 'employee') {
                $query->whereIn(DB::raw('LOWER(category)'), ['employee', 'employer', 'employeer', 'industri']);
            } else {
                $query->where('category', $category);
            }
        }


        if (in_array($role, ['admin_direktorat', 'admin_pemeringkatan']) && $request->filled('fakultas')) {
            $selectedFakultas = strtolower($request->fakultas);
            
            $normalizationMap = [
                'teknik' => 'ft',
                'fpbs' => 'fbs',
                'fkip' => 'fip',
                'fis' => 'fish',
                'fe' => 'feb',
                'fppsi' => 'fpsi'
            ];
    
            // Get all aliases that map to the selected faculty
            $aliases = array_keys($normalizationMap, $selectedFakultas);
            
            // Create search terms including selected faculty and its aliases
            $searchTerms = array_merge($aliases, [$selectedFakultas]);
            
            // Add full faculty names for specific faculties
            if ($selectedFakultas === 'feb') {
                $searchTerms[] = 'fakultas ekonomi dan bisnis';
            }
    
            $query->whereIn(DB::raw('LOWER(fakultas)'), array_unique($searchTerms));
        }

        if ($request->filled('sumber_data') && in_array($user->role, ['admin_direktorat', 'admin_pemeringkatan'])) {
            $dataSource = $request->sumber_data;
            if ($dataSource === 'admin_only') {
                $adminUserIds = User::whereIn('role', ['admin_direktorat', 'admin_pemeringkatan'])->pluck('id');
                $query->where(function ($q) use ($adminUserIds) {
                    $q->whereIn('user_id', $adminUserIds)
                      ->orWhereNull('user_id');
                });
            } elseif ($dataSource === 'non_admin') {
                $query->whereHas('user', function ($q) {
                    $q->whereIn('role', ['fakultas', 'prodi']);
                });
            }
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('filter_date')) {
            $query->whereDate('created_at', $request->filter_date);
        }
        $query->orderBy($sort, $direction);


        $respondens = $query->paginate($perPage)->appends($request->query());


        $userInfo = $this->getUserFacultyInfo($user);

        $viewData = ['respondens' => $respondens, 'user_info' => $userInfo];
        $routePrefix = '';

        switch ($role) {
            case 'admin_direktorat':
                $routePrefix = 'admin';
                return view('admin.respondenadmin', $viewData + ['routePrefix' => $routePrefix]);
            case 'admin_pemeringkatan':
                $routePrefix = 'admin_pemeringkatan';
                return view('admin_pemeringkatan.responden.index', $viewData + ['routePrefix' => $routePrefix]);
            case 'fakultas':
                $routePrefix = 'fakultas';
                return view('fakultas.respondenadmin', $viewData + ['routePrefix' => $routePrefix]);
            case 'prodi':
                $routePrefix = 'prodis';
                return view('prodis.respondenadmin', $viewData + ['routePrefix' => $routePrefix]);
            default:
                Log::error('Responden Index: Unhandled role.', ['user_id' => $user->id, 'role' => $role]);
                return redirect('/')->with('error', 'Akses tidak sah.');
        }
    }


    public function create()
    {
        $role = Auth::user()->role;
        
        if (!in_array($role, ['admin_direktorat', 'admin_pemeringkatan', 'fakultas'])) {
            return redirect()->back()->with('error', 'Anda tidak diizinkan membuat responden.');
        }
        
        // Determine the view based on role
        $view = match($role) {
            'admin_pemeringkatan' => 'admin_pemeringkatan.responden.create',
            'fakultas' => 'fakultas.responden.create',
            default => 'admin.responden.create'
        };
        
        return view($view);
    }

    public function store(StoreRespondenRequest $request)
    {
        $user = Auth::user();
        $role = $user->role;
        $respondenValidated = $request->validated();

        if (!in_array($role, ['admin_direktorat', 'admin_pemeringkatan', 'fakultas', 'prodi'])) {
            return redirect()->back()->with('error', 'Anda tidak diizinkan menyimpan responden.')->withInput();
        }



        $responden = Responden::create([
            'title' => $respondenValidated['responden_title'],
            'fullname' => $respondenValidated['responden_fullname'],
            'jabatan' => $respondenValidated['responden_jabatan'],
            'instansi' => $respondenValidated['responden_instansi'],
            'email' => $respondenValidated['email'],
            'phone_responden' => $respondenValidated['phone_responden'],
            'nama_dosen_pengusul' => $respondenValidated['responden_dosen'],
            'phone_dosen' => $respondenValidated['responden_dosen_phone'],
            'fakultas' => $respondenValidated['responden_fakultas'],
            'category' => $respondenValidated['responden_category'],
            'user_id' => $user->id,

        ]);

        $redirectRouteName = 'admin.responden.index';
        if ($role === 'fakultas') {
            $redirectRouteName = 'fakultas.responden.index';
        } elseif ($role === 'prodi') {
            $redirectRouteName = 'prodis.responden.index';
        } elseif ($role === 'admin_pemeringkatan') {
            $redirectRouteName = 'admin_pemeringkatan.responden.index';
        }

        return redirect(route($redirectRouteName))->with('success', 'Responden berhasil ditambahkan!');
    }

    public function show(Responden $responden)
    {
        $user = Auth::user();
        $role = $user->role;
        $userInfo = $this->getUserFacultyInfo($user);

        if (($role === 'fakultas' || $role === 'prodi') && $userInfo['faculty_code']) {
            if ($responden->fakultas !== $userInfo['faculty_code']) {
                return redirect()->route($role . '.responden.index')->with('error', 'Anda tidak diizinkan melihat detail responden ini.');
            }
        } elseif (!in_array($role, ['admin_direktorat', 'admin_pemeringkatan'])) {
            return redirect()->route($role . '.dashboard')->with('error', 'Akses tidak sah.');
        }

        return response()->json($responden);
    }

    public function edit(Request $request, Responden $responden)
    {
        $user = Auth::user();
        $role = $user->role;
        $userInfo = $this->getUserFacultyInfo($user);


        if ($role === 'fakultas') {
            $userInfo = $this->getUserFacultyInfo($user);
            if (!$userInfo['faculty_code'] || $responden->fakultas !== $userInfo['faculty_code']) {
                if ($request->wantsJson()) {
                    return response()->json(['message' => 'Akses ditolak.'], 403);
                }
                return redirect()->back()->with('error', 'Akses ditolak.');
            }
        } elseif ($role === 'prodi') {
            if ($responden->user_id !== $user->id) {
                if ($request->wantsJson()) {
                    return response()->json(['message' => 'Akses ditolak. Anda hanya boleh mengedit data yang Anda buat.'], 403);
                }
                return redirect()->back()->with('error', 'Akses ditolak. Anda hanya boleh mengedit data yang Anda buat.');
            }
        } elseif (!in_array($role, ['admin_direktorat', 'admin_pemeringkatan'])) {
            if ($request->wantsJson()) {
                return response()->json(['message' => 'Akses ditolak.'], 403);
            }
            return redirect()->back()->with('error', 'Akses ditolak.');
        }

        // If AJAX request, return JSON data
        if ($request->wantsJson()) {
            return response()->json($responden);
        }

        //permission view role (to do list)
        $view = match($role) {
            'admin_pemeringkatan' => 'admin_pemeringkatan.responden.edit',
            'fakultas' => 'fakultas.responden.edit',
            'prodi' => 'prodis.responden.edit',
            default => 'admin.responden.edit'
        };

        return view($view, compact('responden'));
    }


    public function update(UpdateRespondenRequest $request, Responden $responden)
    {
        $user = Auth::user();
        $role = $user->role;
        $validated = $request->validated();


        if ($role === 'prodi') {
            if ($responden->user_id !== $user->id) {
                return redirect()->back()->with('error', 'Akses ditolak. Anda tidak diizinkan memperbarui data ini.');
            }
        } elseif ($role === 'fakultas') {
            $userInfo = $this->getUserFacultyInfo($user);
            if ($responden->fakultas !== $userInfo['faculty_code']) {
                return redirect()->back()->with('error', 'Anda tidak diizinkan memperbarui responden ini.');
            }
        }

        $responden->update($validated);

        $redirectRoute = match($role) {
            'admin_pemeringkatan' => 'admin_pemeringkatan.responden.index',
            'prodi' => 'prodi.responden.index',
            'fakultas' => 'fakultas.responden.index',
            default => 'admin.responden.index'
        };

        return redirect()->route($redirectRoute)->with('success', 'Data responden berhasil diperbarui');
    }

    public function updateStatus(Request $request, $id)
    {
        if (!in_array(Auth::user()->role, ['admin_direktorat', 'admin_pemeringkatan'])) {
            return response()->json(['message' => 'Unauthorized to update status'], 403);
        }

        $validated = $request->validate([
            'status' => ['required', Rule::in(['belum', 'done', 'dones', 'clear'])]
        ]);

        $responden = Responden::findOrFail($id);
        $newStatus = $validated['status'];

        if ($newStatus === 'done' && $responden->status !== 'done') {
            $token = $responden->token ?? Str::random(40);

            $responden->update([
                'status' => $newStatus,
                'token' => $token
            ]);

            try {
                $email = trim((string) $responden->email);
                if ($email === '') {
                    throw new \Exception('Email responden tidak boleh kosong');
                }
                if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                    throw new \Exception("Format email responden tidak valid: {$email}");
                }
                if (empty($responden->fullname)) {
                    throw new \Exception('Nama responden tidak boleh kosong');
                }
                Mail::to($email)->send(new RespondenInvitationMail($responden));

                return response()->json([
                    'message' => 'Status berhasil diperbarui dan email telah dikirim.',
                    'new_status' => $newStatus,
                    'email_sent' => true,
                ]);
            } catch (\Exception $e) {
                Log::error('Email error for responden ' . $responden->id . ': ' . $e->getMessage());

                return response()->json([
                    'message' => 'Status berhasil diupdate, tapi email gagal dikirim: ' . $e->getMessage(),
                    'new_status' => $newStatus,
                    'email_sent' => false,
                ], 200);
            }
        } else {

            $responden->update(['status' => $newStatus]);
            return response()->json([
                'message' => 'Status berhasil diperbarui.',
                'new_status' => $newStatus
            ]);
        }
    }

    public function destroy(Request $request, Responden $responden)
    {
        $user = Auth::user();
        $role = $user->role;
        $userInfo = $this->getUserFacultyInfo($user);

        if ($role === 'fakultas') {
            if ($responden->fakultas !== $userInfo['faculty_code']) {
                if ($request->ajax()) {
                    return response()->json(['message' => 'Anda tidak diizinkan menghapus responden ini.'], 403);
                }
                return redirect()->back()->with('error', 'Anda tidak diizinkan menghapus responden ini.');
            }
        } elseif ($role === 'prodi') {
            if ($responden->user_id !== $user->id) {
                if ($request->ajax()) {
                    return response()->json(['message' => 'Anda tidak diizinkan menghapus responden ini.'], 403);
                }
                return redirect()->back()->with('error', 'Anda tidak diizinkan menghapus responden ini.');
            }
        } elseif (!in_array($role, ['admin_direktorat', 'admin_pemeringkatan'])) {
            if ($request->ajax()) {
                return response()->json(['message' => 'Anda tidak diizinkan menghapus responden ini.'], 403);
            }
            return redirect()->back()->with('error', 'Anda tidak diizinkan menghapus responden ini.');
        }

        try {
            $responden->delete();

            if ($request->ajax()) {
                return response()->json(['message' => 'Responden berhasil dihapus.']);
            }

            $redirectRouteName = 'admin.responden.index';
            if ($role === 'fakultas') $redirectRouteName = 'fakultas.responden.index';
            elseif ($role === 'prodi') $redirectRouteName = 'prodis.responden.index';
            elseif ($role === 'admin_pemeringkatan') $redirectRouteName = 'admin_pemeringkatan.responden.index';

            return redirect()->route($redirectRouteName)->with('success', 'Responden berhasil dihapus.');
        } catch (\Exception $e) {
            Log::error('Error deleting responden: ' . $e->getMessage());

            if ($request->ajax()) {
                return response()->json(['message' => 'Gagal menghapus responden.'], 500);
            }

            return redirect()->back()->with('error', 'Gagal menghapus responden.');
        }
    }

    public function import(Request $request)
    {
        if (!in_array(Auth::user()->role, ['admin_direktorat', 'admin_pemeringkatan', 'fakultas', 'prodi'])) {

            if ($request->wantsJson()) {
                return response()->json(['success' => false, 'message' => 'Unauthorized action.'], 403);
            }
            return redirect()->back()->with('error', 'Unauthorized action.');
        }

        $validator = \Illuminate\Support\Facades\Validator::make($request->all(), [
            'file' => 'required|mimes:xlsx,xls'
        ]);

        if ($validator->fails()) {
            $errorMessage = $validator->errors()->first();
            if ($request->wantsJson()) {
                return response()->json(['success' => false, 'message' => $errorMessage], 422); 
            }
            return redirect()->back()->with('error', $errorMessage);
        }

        try {
            $userId = Auth::id();
            $import = new RespondenImport($userId, $request->has('skip_duplicates'));
            Excel::import($import, $request->file('file'));


            $importedCount = $import->getImportedCount();
            $skippedCount = $import->getSkippedCount();


            $successMessage = "Proses impor selesai!\n\n• Berhasil diimpor: {$importedCount} baris\n• Dilewati (duplikat): {$skippedCount} baris";


            if ($request->wantsJson()) {
                return response()->json(['success' => true, 'message' => $successMessage]);
            }


            return redirect()->back()->with('success', $successMessage);
        } catch (\Maatwebsite\Excel\Validators\ValidationException $e) {
            $failures = $e->failures();
            $errorMessages = [];
            foreach ($failures as $failure) {
                $errorMessages[] = 'Baris ' . $failure->row() . ': ' . implode(', ', $failure->errors());
            }
            $finalMessage = 'Error validasi saat impor: ' . implode('; ', $errorMessages);

            if ($request->wantsJson()) {
                return response()->json(['success' => false, 'message' => $finalMessage], 422);
            }
            return redirect()->back()->with('error', $finalMessage);
        } catch (\Exception $e) {
            Log::error('Import Error: ' . $e->getMessage() . ' Trace: ' . $e->getTraceAsString());
            $finalMessage = 'Terjadi kesalahan pada server saat impor: ' . $e->getMessage();

            if ($request->wantsJson()) {
                return response()->json(['success' => false, 'message' => $finalMessage], 500); 
            }
            return redirect()->back()->with('error', $finalMessage);
        }
    }

    public function filter(Request $request)
    {
        if (!in_array(Auth::user()->role, ['admin_direktorat', 'admin_pemeringkatan'])) {
            return redirect()->back()->with('error', 'Unauthorized action.');
        }

        $query = Responden::query();
        if ($request->filled('email')) {
            $query->where('email', 'like', '%' . $request->email . '%');
        }
        if ($request->filled('phone')) {
            $query->where('phone_responden', 'like', '%' . $request->phone . '%');
        }
        if ($request->filled('category')) {
            $query->where('category', $request->category);
        }
        if ($request->filled('fakultas')) {
            $query->where('fakultas', $request->fakultas);
        }
        if ($request->filled('tahun') && \Illuminate\Support\Facades\Schema::hasColumn('respondens', 'tahun')) {
            $query->where('tahun', $request->tahun);
        } elseif ($request->filled('tahun')) {
            $query->whereYear('created_at', $request->tahun);
        }

        $respondens = $query->paginate(25)->appends($request->query());


        $role = Auth::user()->role;
        $viewName = 'admin.respondenadmin'; 
        if ($role === 'admin_pemeringkatan') {
            $viewName = 'admin_pemeringkatan.respondenadmin';
        }

        return view($viewName, compact('respondens'));
    }
}
