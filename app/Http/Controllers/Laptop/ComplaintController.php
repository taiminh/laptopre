<?php

namespace App\Http\Controllers\Laptop;

use App\Http\Controllers\Controller;

use Illuminate\Http\Request;
use App\Model\Complaint; // Gọi Model vừa tạo
use Mail;
use App\Mail\ComplaintSubmittedMail;

class ComplaintController extends Controller
{
    // Hàm hiển thị trang liên hệ/khiếu nại
    public function index()
    {
        return view('laptop.complaint.index'); // Bác trỏ đúng đường dẫn view của bác nhé
    }

    // Hàm xử lý lưu dữ liệu
    public function store(Request $request)
    {
        $request->validate([
            'topic'    => 'required|string',
            'title'    => 'required|string|max:255',
            'content'  => 'required|string',
            'fullname' => 'required|string|max:100',
            'phone'    => 'required|string|max:20',
        ], [
            'topic.required'    => 'Vui lòng chọn chủ đề.',
            'title.required'    => 'Vui lòng nhập tiêu đề.',
            'content.required'  => 'Vui lòng nhập nội dung chi tiết.',
            'fullname.required' => 'Vui lòng nhập họ và tên.',
            'phone.required'    => 'Vui lòng nhập số điện thoại.',
        ]);

        try {
            $payload = $request->all();
            $payload['content'] = \App\Support\BranchCatalog::appendNote($request, (string) ($payload['content'] ?? ''));
            $mailData = Complaint::create($payload);
            
            Mail::to('taiembkdn@gmail.com')->send(new ComplaintSubmittedMail($mailData));
            Mail::to('thanhhuong@laptopre.vn')->send(new ComplaintSubmittedMail($mailData));

            /* 
             * Nếu bác muốn gửi thêm 1 bản copy cho khách hàng để họ yên tâm là đã gửi thành công:
             * Bỏ comment 3 dòng code dưới đây nhé!
             */
            if(!empty($mailData->email)){
                Mail::to($mailData->email)->send(new ComplaintSubmittedMail($mailData));
            }
            // Xử lý gửi email thông báo cho Admin ở đây (Nếu cần)

            return redirect()->back()->with('success', 'Gửi liên hệ thành công! Thanh Hương Technology sẽ phản hồi quý khách trong thời gian sớm nhất.');
        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'Có lỗi xảy ra, vui lòng thử lại sau!')->withInput();
        }
    }
}