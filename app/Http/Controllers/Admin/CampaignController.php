<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Model\Campaign;
use App\Model\CampaignItem;
use App\Model\Config;
use App\Model\Policy;
use App\Model\Setting;

class CampaignController extends Controller
{
    // ==========================================
    // 1. QUẢN LÝ CHƯƠNG TRÌNH (CAMPAIGNS)
    // ==========================================
    public function index()
    {
        $campaigns = Campaign::orderBy('id', 'desc')->get();
        $policies = Policy::where('type', 'active')->get(); // Lấy danh sách policy
        return view('admin.campaign.index', compact('campaigns', 'policies'));
    }

    public function store(Request $request)
    {
        $campaign = new Campaign();
        $campaign->name = $request->name;
        $campaign->slug = \Str::slug($request->name);
        $campaign->type = $request->type ?? 'event';
        $campaign->start_date = $request->start_date;
        $campaign->end_date = $request->end_date;
        $campaign->policy_id = $request->policy_id;
        $campaign->save();

        return redirect()->back()->with('success', 'Thêm chương trình thành công!');
    }

    // Hàm dùng chung để update Text, Date, Active, Select qua AJAX
    public function ajaxUpdateField(Request $request)
    {
        $campaign = Campaign::find($request->id);
        if($campaign) {
            $field = $request->field;
            $campaign->$field = $request->value;
            $campaign->save();
            return response()->json(['status' => 'success']);
        }
        return response()->json(['status' => 'error'], 400);
    }

    public function products($campaign_id)
    {
        $campaign = Campaign::findOrFail($campaign_id);
        
        // 1. Lấy và SẮP XẾP $items theo 3 cấp độ
        // Gọi with() lồng các bảng để tránh lỗi N+1 Query và có dữ liệu chấm điểm Status
        $items = CampaignItem::with(['config.color.product.parameter'])
            ->where('campaign_id', $campaign_id)
            ->get()
            ->sort(function ($a, $b) {
                
                // ==========================================
                // ƯU TIÊN 1: Vị trí kéo thả (position) TĂNG DẦN
                // ==========================================
                if ($a->position !== $b->position) {
                    return $a->position <=> $b->position; 
                }
                
                // ==========================================
                // ƯU TIÊN 2: Số lượng tồn kho (sl_inventory) GIẢM DẦN
                // ==========================================
                $invA = $a->config->sl_inventory ?? 0;
                $invB = $b->config->sl_inventory ?? 0;
                
                if ($invA !== $invB) {
                    return $invB <=> $invA; // $invB trước $invA để ra thứ tự giảm dần
                }

                // ==========================================
                // ƯU TIÊN 3: Trạng thái (Còn hàng > Hết hàng...)
                // ==========================================
                // Tạo hàm nội bộ đánh trọng số điểm (Điểm càng cao ưu tiên hiển thị trước)
                $getScore = function ($status) {
                    switch ($status) {
                        case 1: return 5; // Còn hàng (Ưu tiên cao nhất)
                        case 2: return 4; // Hàng sắp về
                        case 3: return 3; // Vui lòng gọi
                        case 4: return 2; // Tạm hết hàng
                        case 0: return 1; // Hết hàng (Ưu tiên thấp nhất)
                        default: return 0;
                    }
                };

                // Lấy status của sản phẩm (nếu không có thì mặc định là -1)
                $statusA = $a->config->color->product->status ?? -1;
                $statusB = $b->config->color->product->status ?? -1;

                // So sánh điểm trạng thái (GIẢM DẦN)
                return $getScore($statusB) <=> $getScore($statusA); 
            })
            ->values(); // Reset lại index của mảng sau khi sort
            
        $existingConfigIds = $items->pluck('config_id')->toArray();
        
        // 2. Lấy danh sách Config kèm Tên Product để đưa vào Select2
        $configs = Config::with('color.product')
            ->whereNotIn('id', $existingConfigIds)
            ->where('active', 1)
            ->whereHas('color.product', function ($query) {
                $query->where('active', 1);
            })
            ->get();
            
        return view('admin.campaign.product', compact('campaign', 'items', 'configs'));
    }

    public function addProducts(Request $request, $campaign_id)
    {
        $config_ids = $request->config_ids; // Mảng các ID từ Select Multiple
        
        if ($config_ids) {
            // 1. Tìm vị trí lớn nhất hiện tại trong chiến dịch, nếu chưa có sp nào thì gán bằng 0
            $maxPosition = CampaignItem::where('campaign_id', $campaign_id)->max('position') ?? 0;

            foreach ($config_ids as $config_id) {
                // 2. Kiểm tra xem sản phẩm này đã có trong chiến dịch chưa
                $existingItem = CampaignItem::where('campaign_id', $campaign_id)
                                            ->where('config_id', $config_id)
                                            ->first();
                
                // 3. Nếu chưa có thì mới thêm vào và gán vị trí cuối cùng
                if (!$existingItem) {
                    $maxPosition++; // Tăng vị trí lên 1 đơn vị cho sản phẩm mới
                    
                    CampaignItem::create([
                        'campaign_id' => $campaign_id, 
                        'config_id' => $config_id,
                        'promotion_price' => 0, 
                        'is_active' => 1,
                        'position' => $maxPosition // Đẩy xuống cuối danh sách
                    ]);
                }
            }
        }
        
        return redirect()->back()->with('success', 'Thêm sản phẩm thành công!');
    }

    // Cập nhật Giá, Limit Qty, Active của Item qua AJAX
    public function ajaxUpdateItemField(Request $request)
    {
        $item = CampaignItem::find($request->id);
        if($item) {
            $field = $request->field;
            $item->$field = $request->value;
            $item->save();
            return response()->json(['status' => 'success']);
        }
        return response()->json(['status' => 'error'], 400);
    }

    public function deleteItem($id)
    {
        CampaignItem::destroy($id);
        return redirect()->back()->with('success', 'Đã xóa sản phẩm khỏi chương trình!');
    }

    public function deletePicture($id){
	    $setting = Setting::findOrFail($id);
	    
        if(@getimagesize('https://laptopre.vn'.$setting->value)){
        	$app_path = str_replace("\\", '/', public_path());
	        $file = $app_path.$setting->value;
	        if (file_exists($file)){
	            unlink($file);
	        }
	    }
	    $setting->value = "";
    	$setting->update();
    	return redirect()->back()->with('success', 'Xoá thành công');
	}

    public function updatePositions(Request $request)
    {
        $ids = $request->input('ids');
        
        if (empty($ids) || !is_array($ids)) {
            return response()->json(['success' => false, 'message' => 'Dữ liệu không hợp lệ.']);
        }

        try {
            \DB::beginTransaction();

            // Vòng lặp update vị trí. index 0 sẽ là vị trí 1
            foreach ($ids as $index => $id) {
                // LƯU Ý: Thay 'CampaignItem' bằng tên Model thực tế của bạn (ví dụ: CampaignProduct)
                // Hoặc dùng DB query trực tiếp nếu bạn không dùng Model
                \DB::table('campaign_items') // Thay tên bảng thực tế lưu các item của campaign
                    ->where('id', $id)
                    ->update(['position' => $index + 1]);
            }

            \DB::commit();
            return response()->json(['success' => true, 'message' => 'Cập nhật vị trí thành công!']);

        } catch (\Exception $e) {
            \DB::rollBack();
            return response()->json(['success' => false, 'message' => 'Lỗi: ' . $e->getMessage()]);
        }
    }
}