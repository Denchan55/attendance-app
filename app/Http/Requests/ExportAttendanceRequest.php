<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class ExportAttendanceRequest extends FormRequest
{
    /**
     * この操作を実行してよいかを判定する。管理者の確認は、ルートのadminミドルウェアで済んでいるため、常に許可する。
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * CSV 出力で受け取る、user_id と year_month の入力ルール。
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'user_id' => ['required', 'integer', 'exists:users,id'],
            'year_month' => ['required', 'date_format:Y-m'],
        ];
    }
}
