<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Model\Brand;
use App\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class UserController extends Controller
{
    protected function ensureSuperAdmin()
    {
        if (!Auth::check() || (int) Auth::user()->role !== 0) {
            return redirect(route('admin.index.index'))->with('error', 'Bạn không có quyền quản lý tài khoản.');
        }
        return null;
    }

    public function index()
    {
        if ($deny = $this->ensureSuperAdmin()) return $deny;
        $users = User::with('brand')
            ->orderByRaw('CASE role WHEN 0 THEN 0 WHEN 3 THEN 1 WHEN 2 THEN 2 WHEN 1 THEN 3 ELSE 4 END')
            ->orderBy('id', 'asc')
            ->get();
        return view('admin.user.index', compact('users'));
    }

    public function getAdd()
    {
        if ($deny = $this->ensureSuperAdmin()) return $deny;
        $brands = Brand::with('user')->get();
        return view('admin.user.add', compact('brands'));
    }

    public function postAdd(Request $request)
    {
        if ($deny = $this->ensureSuperAdmin()) return $deny;

        $request->validate([
            'name'     => 'required',
            'email'    => 'required|unique:users,email',
            'password' => 'required|confirmed|min:4',
            'role'     => 'required|in:0,1,2,3',
        ]);

        $user = new User([
            'name'  => trim($request->name),
            'email' => trim($request->email),
        ]);
        $user->password = bcrypt(trim($request->password));
        $user->role = (int) $request->role;
        $user->active = ($user->role === 2) ? (int) $request->input('active', 0) : 1;
        $user->save();

        if ($user->role === 2 && is_array($request->brand_id)) {
            foreach ($request->brand_id as $brand_id) {
                $brand = Brand::find($brand_id);
                if ($brand) {
                    $brand->user_id = $user->id;
                    $brand->save();
                }
            }
        }

        return redirect(route('admin.user.index'))->with('msg', 'Thêm tài khoản thành công');
    }

    public function getEdit($id)
    {
        if ($deny = $this->ensureSuperAdmin()) return $deny;
        $user = User::with('brand')->findOrFail($id);
        $brands = Brand::with('user')->get();
        return view('admin.user.edit', compact('user', 'brands'));
    }

    public function postEdit(Request $request, $id)
    {
        if ($deny = $this->ensureSuperAdmin()) return $deny;

        $request->validate([
            'name' => 'required',
            'role' => 'nullable|in:0,1,2,3',
        ]);

        $user = User::findOrFail($id);
        $user->name = trim($request->name);

        if ($request->filled('password')) {
            $user->password = bcrypt(trim($request->password));
        }

        // Không cho tự hạ quyền Super Admin của chính mình
        if ($request->filled('role')) {
            $newRole = (int) $request->role;
            if ((int) $user->id === (int) Auth::id() && $newRole !== 0) {
                return redirect()->back()->with('error', 'Không thể tự hạ quyền Super Admin của chính tài khoản đang đăng nhập.');
            }
            $user->role = $newRole;
        }

        if ($request->has('active')) {
            $user->active = ((int) $user->role === 2) ? (int) $request->active : 1;
        } elseif ((int) $user->role !== 2) {
            $user->active = 1;
        }

        $user->save();

        // Cập nhật phân quyền hãng / danh mục quản lý cho role == 2
        if ((int) $user->role === 2) {
            if ($request->has('brand_sync')) {
                Brand::where('user_id', $user->id)->update(['user_id' => null]);
                $selected = (array) $request->input('brand_id', []);
                if (!empty($selected)) {
                    Brand::whereIn('id', array_map('intval', $selected))->update(['user_id' => $user->id]);
                }
            }
        } else {
            Brand::where('user_id', $user->id)->update(['user_id' => null]);
        }

        return redirect(route('admin.user.index'))->with('msg', 'Cập nhật tài khoản & phân quyền thành công');
    }

    public function delete($id)
    {
        if ($deny = $this->ensureSuperAdmin()) return $deny;

        if ((int) $id === (int) Auth::id()) {
            return redirect(route('admin.user.index'))->with('error', 'Không thể tự xoá tài khoản đang đăng nhập.');
        }

        $user = User::findOrFail($id);
        Brand::where('user_id', $user->id)->update(['user_id' => null]);
        $user->delete();

        return redirect(route('admin.user.index'))->with('msg', 'Xoá tài khoản thành công');
    }
}
