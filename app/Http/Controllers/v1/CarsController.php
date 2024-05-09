<?php
 
namespace App\Http\Controllers\v1;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Car;
use Validator;
use App\Models\Category;
use DB;
class CarsController extends Controller
{
    public function save(Request $request){
        $validator = Validator::make($request->all(), [
            'title_ar' => 'required',
            'title_en' => 'required',
            'brand_id' => 'required',
            'model_id' => 'required',
        ]);
        if ($validator->fails()) {
            $response = [
                'success' => false,
                'message' => 'Validation Error.', $validator->errors(),
                'status'=> 500
            ];
            return response()->json($response, 404);
        }

        $data = Car::create($request->all());
        if (is_null($data)) {
            $response = [
            'data'=>$data,
            'message' => 'error',
            'status' => 500,
        ];
        return response()->json($response, 200);
        }
        $response = [
            'data'=>$data,
            'success' => true,
            'status' => 200,
        ];
        return response()->json($response, 200);
    }

    public function getById(Request $request){
        $validator = Validator::make($request->all(), [
            'id' => 'required',
        ]);
        if ($validator->fails()) {
            $response = [
                'success' => false,
                'message' => 'Validation Error.', $validator->errors(),
                'status'=> 500
            ];
            return response()->json($response, 404);
        }

        $data = Car::find($request->id);
        // if($data && $data->cate_id && $data->cate_id !=null){
        //     $cats = Category::where('id',$data->cate_id)->first();
        //     $data->web_cates_data = $cats;
        // }

        if (is_null($data)) {
            $response = [
                'success' => false,
                'message' => 'Data not found.',
                'status' => 404
            ];
            return response()->json($response, 404);
        }

        $response = [
            'data'=>$data,
            'success' => true,
            'status' => 200,
        ];
        return response()->json($response, 200);
    }

    public function getByQuery(Request $request){
        $validator = Validator::make($request->all(), [
            // 'brand_id' => 'required',
        ]);
        if ($validator->fails()) {
            $response = [
                'success' => false,
                'message' => 'Validation Error.', $validator->errors(),
                'status'=> 500
            ];
            return response()->json($response, 404);
        }

        $data = Car::where('active', '1');

        if (isset($request->brand_id)){
            $data->where('brand_id', $request->brand_id);
        }

        if (isset($request->model_id)){
            $data->where('model_id', $request->model_id);
        }

        if (isset($request->category_id)){
            $data->where('category_id', $request->category_id);
        }

        if (isset($request->year)){
            $data->where('year_of_manufacture', $request->year);
        }

        if (isset($request->type)){
            $data->where('type', $request->type);
        }

        if (isset($request->condition)){
            $data->where('condition', $request->condition);
        }

        $data = $data->get();

        // if($data && $data->cate_id && $data->cate_id !=null){
        //     $cats = Category::where('id',$data->cate_id)->first();
        //     $data->web_cates_data = $cats;
        // }

        if (is_null($data)) {
            $response = [
                'success' => false,
                'message' => 'Data not found.',
                'status' => 404
            ];
            return response()->json($response, 404);
        }

        $response = [
            'data'=>$data,
            'success' => true,
            'status' => 200,
        ];
        return response()->json($response, 200);
    }

    public function calculateInstallment(Request $request){
        $validator = Validator::make($request->all(), [
            'brand_id' => 'required',
            'model_id' => 'required',
            'category_id' => 'required',
            'year_of_manufacture' => 'required',
            'type' => 'required',
            'down_payment' => 'required',
            'months' => 'required',
            
        ]);
        if ($validator->fails()) {
            $response = [
                'success' => false,
                'message' => 'Validation Error.', $validator->errors(),
                'status'=> 500
            ];
            return response()->json($response, 404);
        }

        $data = Car::where('active', '1');

        if (isset($request->brand_id)){
            $data->where('brand_id', $request->brand_id);
        }

        if (isset($request->model_id)){
            $data->where('model_id', $request->model_id);
        }

        if (isset($request->category_id)){
            $data->where('category_id', $request->category_id);
        }

        if (isset($request->year)){
            $data->where('year_of_manufacture', $request->year);
        }

        if (isset($request->type)){
            $data->where('type', $request->type);
        }

        if (isset($request->condition)){
            $data->where('condition', $request->condition);
        }

        $car = $data->get();

        $carPrice = $car->price;
        $downPayment = $request->down_payment;
        $monthsCount = $request->months;

        if ($downPayment * 4 < $carPrice){
            $response = [
                'success' => false,
                'message' => 'Payment must be at least 25% of the price',
                'status' => 404
            ];
            return response()->json($response, 404);
        }

        $remainPrice = $carPrice - $downPayment; // factor
        $remainPrice  = $remainPrice  * 1;

        $installment = $remainPrice / $monthsCount;

        $response = [
            'data'=> $installment,
            'success' => true,
            'status' => 200,
        ];
        return response()->json($response, 200);
    }

    public function update(Request $request){
        $validator = Validator::make($request->all(), [
            'id' => 'required',
        ]);
        if ($validator->fails()) {
            $response = [
                'success' => false,
                'message' => 'Validation Error.', $validator->errors(),
                'status'=> 500
            ];
            return response()->json($response, 404);
        }
        $data = Car::find($request->id)->update($request->all());

        if (is_null($data)) {
            $response = [
                'success' => false,
                'message' => 'Data not found.',
                'status' => 404
            ];
            return response()->json($response, 404);
        }
        $response = [
            'data'=>$data,
            'success' => true,
            'status' => 200,
        ];
        return response()->json($response, 200);
    }

    public function delete(Request $request){
     $validator = Validator::make($request->all(), [
            'id' => 'required',
        ]);
        if ($validator->fails()) {
            $response = [
                'success' => false,
                'message' => 'Validation Error.', $validator->errors(),
                'status'=> 500
            ];
            return response()->json($response, 404);
        }
        $data = Car::find($request->id);
        if ($data) {
            $data->delete();
            $response = [
                'data'=>$data,
                'success' => true,
                'status' => 200,
            ];
            return response()->json($response, 200);
        }
        $response = [
            'success' => false,
            'message' => 'Data not found.',
            'status' => 404
        ];
        return response()->json($response, 404);
    }

    public function getAll(){
        $data = Car::all();
        foreach($data as $loop){
            // if($loop && $loop->cate_id && $loop->cate_id !=null){
            //     $ids = explode(',',$loop->cate_id);
            //     $cats = Category::WhereIn('id',$ids)->get();
            //     $loop->web_cates_data = $cats;
            // }
            // if($loop && $loop->cid && $loop->cid !=null){
            //     $loop->city_data = Cities::find($loop->cid);
            // }
        }
        if (is_null($data)) {
            $response = [
                'success' => false,
                'message' => 'Data not found.',
                'status' => 404
            ];
            return response()->json($response, 404);
        }

        $response = [
            'data'=>$data,
            'success' => true,
            'status' => 200,
        ];
        return response()->json($response, 200);
    }

}
