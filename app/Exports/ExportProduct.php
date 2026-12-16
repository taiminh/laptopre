<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use App\Model\Product;

class ExportProduct implements FromCollection, WithHeadings, ShouldAutoSize
{
    /**
    * @return \Illuminate\Support\Collection
    */
    public function headings(): array
    {
        return ['ID','Tiêu đề'];
    }

    public function __construct($arr){
        $this->arr = $arr;
    }

    public function collection()
    {
        $arr = [];
        if(count($this->arr)){
            $arr = $this->arr;
        }
        
        // $query = "SELECT products.id as pid, products.name as pname,products.description as pdescription, products.slug as pslug, products.status as pstatus, products.min_price as pprice, products.picture as ppicture, parameter.name as paname, config_public_1, config_public_2, config_public_3, config_public_4, config_public_5 FROM products 
        // INNER JOIN parameter_product ON products.id = parameter_product.product_id 
        // INNER JOIN parameters ON parameter_product.parameter_id = parameters.id 
        // WHERE product_user.created_at BETWEEN '$yesterday' AND  '$today'";
        $query = Product::select('products.id as pid', 'products.name as pname')
        // ->whereIn('id', $arr)
        ->orderBy('id', 'desc')->get();
        
        
        $allproduct = collect($query);
        return $allproduct;
    }
}
