<?php

namespace App\Http\Controllers\Admin;

use App\Exports\ExportProduct;
use App\Http\Controllers\Controller;
use App\Model\Config;
use App\Model\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Maatwebsite\Excel\Facades\Excel;

class AjaxController extends Controller
{
    public function activeProduct(Request $request)
    {
        $user = Auth::user();
        $role = (int) ($user ? $user->role : -1);
        $isAdminOrSuper = $user && $user->isAdminOrSuper();

        $all_id = array_filter((array) $request->input('check', []));
        $config_id = array_filter((array) $request->input('config', []));
        $modify_price = (int) $request->input('modify_price', 0);

        // Chặn thao tác xóa hàng loạt nếu không phải Super Admin / Admin
        if ($request->delete) {
            if (!$isAdminOrSuper) {
                return redirect()->back()->with('error', 'Chỉ quản trị viên mới được phép xóa sản phẩm hàng loạt.');
            }
            if (!empty($all_id)) {
                $prodCtrl = app(ProductController::class);
                foreach ($all_id as $id) {
                    $prodCtrl->delete($id);
                }
            }
            return redirect()->back()->with('msg', 'Đã xóa các sản phẩm được chọn.');
        }

        if (!$isAdminOrSuper && $role !== 2) {
            return redirect()->back()->with('error', 'Tài khoản của bạn không có quyền cập nhật sản phẩm hàng loạt.');
        }

        if ($request->display && !empty($all_id)) {
            Product::whereIn('id', $all_id)->update(['active' => 1]);
        } elseif ($request->hide && !empty($all_id)) {
            Product::whereIn('id', $all_id)->update(['active' => 0]);
        } elseif ($request->export && !empty($all_id)) {
            return Excel::download(new ExportProduct($all_id), 'products.xlsx');
        } elseif ($request->flashsale && !empty($all_id)) {
            Product::whereIn('id', $all_id)->update(['flash_sale' => 1]);
        } elseif ($request->increase && !empty($config_id)) {
            foreach ($config_id as $id) {
                $config = Config::find($id);
                if (!$config) continue;
                $config->price += $modify_price;
                $config->price_promotion += $modify_price;
                if ($config->price_online) {
                    $config->price_online += $modify_price;
                }
                $config->save();
            }
        } elseif ($request->decrease && !empty($config_id)) {
            foreach ($config_id as $id) {
                $config = Config::find($id);
                if (!$config) continue;
                $config->price = max(0, $config->price - $modify_price);
                $config->price_promotion = max(0, $config->price_promotion - $modify_price);
                if ($config->price_online) {
                    $config->price_online = max(0, $config->price_online - $modify_price);
                }
                $config->save();
            }
        }

        return redirect()->back()->with('msg', 'Cập nhật hàng loạt thành công');
    }

    public function statusProduct()
    {
        // Reserved
    }
}
