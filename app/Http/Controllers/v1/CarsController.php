<?php
 
namespace App\Http\Controllers\v1;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Car;
use App\Models\CarBrand;
use App\Models\CarModel;
use App\Models\CarType;
use App\Models\CarColor;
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

        $colorItemsArr = [];
        $colorItemsIdsArr = [];
        if(isset($request->colors)){
            foreach ($request->colors as $item) {
                $itemId = -1;
                if(isset($item['id'])){
                    $itemId = $item['id'];
                }
                $colorItem = CarColor::firstOrNew(['id' =>  $itemId]);
                $colorItem->title_ar = $item['title_ar'];
                $colorItem->title_en = $item['title_en'];
                $colorItem->code = $item['code'];
                $colorItem->images = $item['images'];
                $colorItem->order = $item['order'];
                $colorItem->car_id = $data->id;
                $colorItem->save();

                array_push($colorItemsIdsArr ,$colorItem->id);
                // array_push($colorItemsArr ,$colorItem);
            }
            // $car->colors()->delete();
            // $car->colors()->saveMany($colorItemsArr);
        }

        // save features
        if($request->features_ids != null){
            $ids = explode(',',$request->features_ids);
            $data->features()->sync($ids);
        }else{
            $data->features()->sync([]);
        }

        // delete non exist ids 
        CarColor::where('car_id', $request->id)->whereNotIn('id', $colorItemsIdsArr)->delete();
        $data->refresh();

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

        $data = Car::with('colors')->where('id', $request->id)->first();
        if($data && $data->brand_id && $data->brand_id != null){
            $brand = CarBrand::where('id',$data->brand_id)->first();
            $data->brand = $brand;
        }
        if($data && $data->model_id && $data->model_id != null){
            $model = CarModel::where('id',$data->model_id)->first();
            $data->model = $model;
        }
        if($data && $data->type_id && $data->type_id != null){
            $type = CarType::where('id',$data->type_id)->first();
            $data->type = $type;
        }

        $feats = $data->features()->get();
        $data->features_data = $feats;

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

        if (isset($request->type_id)){
            $data->where('type_id', $request->type_id);
        }

        if (isset($request->category_id)){
            $data->where('category_id', $request->category_id);
        }

        if (isset($request->category_id)){
            $data->where('car_id', $request->category_id);
        }

        if (isset($request->year)){
            $data->where('year_of_manufacture', $request->year);
        }

        // if (isset($request->type)){
        //     $data->where('type', $request->type);
        // }

        if (isset($request->condition)){
            $data->where('condition', $request->condition);
        }

        if (isset($request->test_drive)){
            $data->where('test_drive', $request->test_drive);
        }

        $data = $data->get();

        foreach($data as $loop){
            $feats = $loop->features()->get();
            $loop->features_data = $feats;
        }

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
            /*
            'brand_id' => 'required',
            'model_id' => 'required',
            'car_id' => 'required',
            // 'category_id' => 'required',
            // 'year' => 'required',
            // 'type' => 'required',
            'months' => 'required',
            'job' => 'required',
            'down_payment' => 'required|integer',
            // "currency" => "required"
            */
        ]);
        if ($validator->fails()) {
            $response = [
                'success' => false,
                'message' => 'Validation Error.', $validator->errors(),
                'status'=> 500
            ];
            return response()->json($response, 404);
        }
/*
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

        if (isset($request->car_id)){
            $data->where('id', $request->car_id);
        }

        if (isset($request->year)){
            $data->where('year_of_manufacture', $request->year);
        }

        if (isset($request->condition)){
            $data->where('condition', $request->condition);
        }

        $car = $data->first();

        if (!isset($car)){
            $response = [
                'success' => false,
                'message' => 'no_car_available_now',
                'status' => 500
            ];
            return response()->json($response, 500);
        }

        $currency = $request->currency;
        $job = $request->job;
        $carPrice = $currency == "JD" ? $car->price_jd : $car->price_usd;
        $downPayment = $request->down_payment;
        $monthsCount = $request->months;
        $installmentFactor = isset($car->installment_factor) ? $car->installment_factor : 1 ;

*/
        /**
         *  new logic
         */

         $currency = $request->currency;
         $job = $request->job;
         $carPrice = $currency == "JD" ? $request->vehicle_price : $request->vehicle_price ;
         $downPayment = $request->vehicle_price - $request->vehicle_price * $request->funding_ratio / 100;
         $monthsCount = $request->duration * 12;

         $fundingAgency = $request->funding_agency;

         if($fundingAgency == 'safwa'){
            $installmentFactor = 0.09;
         }else{
            $installmentFactor = 0.08;
         } 
       
         /*
        if ($downPayment * 4 < $carPrice){
            $response = [
                'success' => false,
                'message' => 'payment_25%_at_least',
                'status' => 500
            ];
            return response()->json($response, 500);
        }
        */

        $remainPrice = $carPrice - $downPayment; // factor
        $noOfYears = $monthsCount / 12 ;
        $remainPrice  = $remainPrice  *  (1 + ($noOfYears * $installmentFactor)) ;

        $installment = 0;
        if($remainPrice > 0){
            $installment = $remainPrice/ $monthsCount;
            $installment = intval($installment);
        }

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
        $car = Car::find($request->id);
        $data = $car->update($request->all());

        $colorItemsArr = [];
        $colorItemsIdsArr = [];
        if(isset($request->colors)){
            foreach ($request->colors as $item) {
                $itemId = -1;
                if(isset($item['id'])){
                    $itemId = $item['id'];
                }
                $colorItem = CarColor::firstOrNew(['id' =>  $itemId]);
                $colorItem->title_ar = $item['title_ar'];
                $colorItem->title_en = $item['title_en'];
                $colorItem->code = $item['code'];
                $colorItem->images = $item['images'];
                $colorItem->order = $item['order'];
                $colorItem->car_id = $request->id;
                $colorItem->save();

                array_push($colorItemsIdsArr ,$colorItem->id);
                // array_push($colorItemsArr ,$colorItem);
            }
            // $car->colors()->delete();
            // $car->colors()->saveMany($colorItemsArr);
        }

        // delete non exist ids 
        CarColor::where('car_id', $request->id)->whereNotIn('id', $colorItemsIdsArr)->delete();

        // save features
        if($request->features_ids != null){
            $ids = explode(',',$request->features_ids);
            $car->features()->sync($ids);
        }else{
            $car->features()->sync([]);
        }

        $car->refresh();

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
        $data = Car::orderBy('id')->get();
        foreach($data as $loop){
            $feats = $loop->features()->get();
            $loop->features_data = $feats;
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
