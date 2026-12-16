<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class InstallmentRequest extends FormRequest
{
	/**
	 * Determine if the user is authorized to make this request.
	 *
	 * @return bool
	 */
	public function authorize()
	{
		return true;
	}

	/**
	 * Get the validation rules that apply to the request.
	 *
	 * @return array
	 */
	public function rules()
	{
		return [
			'gender' => 'required',
			'name' => 'required|max:50',
			'email' => 'required|email|max:50',
			'phone_number' => ['required', 'regex:/^(0|\+84)(\s|\.)?((3[2-9])|(5[689])|(7[06-9])|(8[1-689])|(9[0-46-9]))(\d)(\s|\.)?(\d{3})(\s|\.)?(\d{3})$/'],
			'note' => 'max:100',
			'city_id' => 'not_in:0',
			'district_id' => 'not_in:0',
			'address' => 'required|max:250',
		];
	}
	public function messages()
	{
		return [
			'required' => 'Vui lòng nhập :attribute',
			'max' => 'Vui lòng nhập dưới :max ký tự',
			'not_in' => 'Vui lòng chọn :attribute',
			'email' => 'Vui lòng nhập đúng định dạng :attribute',
			'phone_number.regex' => 'Số điện thoại chưa đúng định dạng',
		];
	}
	public function attributes()
	{
		return [
			'gender' => 'giới tính',
			'name' => 'tên của mình',
			'phone_number' => 'số điện thoại',
			'note' => 'ghi chú',
			'city_id' => 'tỉnh/ thành phố',
			'district_id' => 'quận/ huyện',
			'address' => 'địa chỉ',
			'email' => 'email',
		];
	}
}
