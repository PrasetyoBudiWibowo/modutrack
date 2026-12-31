<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use App\Helper\AppLogger;
use App\Service\MenuService;
use App\Service\AuthService;

class MenuController extends Controller
{
    protected $menuService;
    protected $authService;

    public function __construct(
        MenuService $menuService,
        AuthService $authService,
    ) {
        $this->menuService = $menuService;
        $this->authService = $authService;
    }

    public function getAllMenu()
    {
        $data = $this->menuService->getAllMenu();

        return response()->json([
            'status'  => true,
            'message' => 'Data menu berhasil diambil',
            'data'    => $data,
        ]);
    }

    public function getMenuByModule(string $kdModule)
    {
        $data = $this->menuService->getMenuByModule($kdModule);

        return response()->json([
            'status'  => true,
            'message' => 'Data menu berhasil diambil',
            'data'    => $data,
        ]);
    }

    public function createMenu(Request $request)
    {
        $log = AppLogger::getLogger('createMenu');

        try {

            $isParent = $request->boolean('is_parent');

            $rules = [
                'kd_module' => 'required|string|exists:master_module,kd_module',
                'nama_menu' => 'required|string|max:100',
                'icon_menu' => 'nullable|string|max:50',
                'urutan'    => 'nullable|integer|min:0',
                'platform'  => 'nullable|in:WEB,ANDROID,KEDUANYA',
            ];

            $messages = [
                'kd_module.required'    => 'Module harus dipilih',
                'kd_module.exists'      => 'Module tidak ditemukan',
                'nama_menu.required'    => 'Nama menu tidak boleh kosong',
                'nama_menu.max'         => 'Nama menu maksimal 100 karakter',
                'urutan.integer'        => 'Urutan harus berupa angka',
                'urutan.min'            => 'Urutan minimal 0',
                'platform.in'           => 'Platform harus WEB, ANDROID, atau KEDUANYA',
            ];

            if ($isParent) {
                $rules['icon_menu'] = 'required|string|max:50';
                $messages['icon_menu.required'] = 'Icon wajib diisi untuk parent menu';
            } else {
                $rules['url_menu']    = 'required|string|max:100';
                $rules['parent_menu'] = 'nullable|string|exists:master_menu,kd_menu';
                $messages['url_menu.required']   = 'URL wajib diisi untuk menu';
                $messages['parent_menu.exists']  = 'Parent menu tidak ditemukan';
            }

            $request->validate($rules, $messages);

            $result = $this->menuService->createMenu(
                $request->all(),
                $request->user()->user_name
            );

            if (!$result['status']) {
                return response()->json([
                    'status'  => false,
                    'message' => $result['message'],
                ], 500);
            }

            return response()->json([
                'status'  => true,
                'message' => $result['message'],
            ]);
        } catch (ValidationException $e) {
            return response()->json([
                'status' => false,
                'errors' => $e->errors(),
            ], 422);
        } catch (\Throwable $th) {
            $log->error($th->getMessage());

            return response()->json([
                'status'  => false,
                'message' => 'Terjadi kesalahan pada server',
            ], 500);
        }
    }

    public function toggleStatusMenu(Request $request, string $kdMenu)
    {
        $log = AppLogger::getLogger('toggleStatusMenu');

        try {

            $result = $this->menuService->toggleStatusMenu($kdMenu);

            if (!$result['status']) {
                return response()->json([
                    'status'  => false,
                    'message' => $result['message'],
                ], 404);
            }

            return response()->json([
                'status'  => true,
                'message' => $result['message'],
            ]);
        } catch (\Throwable $th) {
            $log->error($th->getMessage());

            return response()->json([
                'status'  => false,
                'message' => 'Terjadi kesalahan pada server',
            ], 500);
        }
    }

    public function updateMenu(Request $request, string $kdMenu)
    {
        $log = AppLogger::getLogger('updateMenu');

        try {
            $isParent = $request->boolean('is_parent');

            $rules = [
                'nama_menu'     => ['required', 'string', 'max:100'],
                'icon_menu'     => ['nullable', 'string', 'max:50', 'regex:/^[A-Za-z0-9]+$/'],
                'urutan'        => ['nullable', 'integer', 'min:0', 'max:9999'],
                'is_parent'     => ['nullable', 'boolean'],
                'parent_menu'   => ['nullable', 'string', 'max:30'],
                'platform'      => ['nullable', 'in:WEB,ANDROID,KEDUANYA'],
            ];

            if ($isParent) {
                $rules['icon_menu'] = ['required', 'string', 'max:50', 'regex:/^[A-Za-z0-9]+$/'];
            } else {
                $rules['url_menu'] = ['required', 'string', 'max:100', 'regex:/^\/[A-Za-z0-9\/_-]*$/'];
            }

            $validated = $request->validate($rules, [
                'nama_menu.required' => 'Nama menu tidak boleh kosong',
                'icon_menu.required' => 'Icon wajib diisi untuk parent menu',
                'icon_menu.regex'    => 'Icon hanya boleh huruf dan angka',
                'url_menu.required'  => 'URL wajib diisi untuk menu',
                'url_menu.regex'     => 'URL harus diawali "/" dan hanya huruf, angka, "-", "_", "/"',
                'platform.in'        => 'Platform harus WEB, ANDROID, atau KEDUANYA',
            ]);

            $result = $this->menuService->updateMenu($kdMenu, $validated);

            if (!$result['status']) {
                return response()->json([
                    'status'  => false,
                    'message' => $result['message'],
                ], $result['code'] ?? 500);
            }

            return response()->json(['status' => true, 'message' => $result['message']]);
        } catch (ValidationException $e) {
            return response()->json(['status' => false, 'errors' => $e->errors()], 422);
        } catch (\Throwable $th) {
            $log->error($th->getMessage());

            return response()->json(['status' => false, 'message' => 'Terjadi kesalahan pada server'], 500);
        }
    }
}
