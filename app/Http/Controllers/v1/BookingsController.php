<?php
 
namespace App\Http\Controllers\v1;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Booking;
use App\Models\Car;
use Validator;
use DB;
class BookingsController extends Controller
{
    // $table->string('phone')->nullable();
    // $table->string('username')->nullable();
    // $table->string('email')->nullable();
    // $table->string('year')->nullable();
    // $table->foreignId("brand_id")->nullable()->constrained('car_brands')->onDelete('cascade');
    // $table->foreignId("model_id")->nullable()->constrained('car_models')->onDelete('cascade');
    // $table->foreignId("category_id")->nullable()->constrained('car_categories')->onDelete('cascade');
    // $table->foreignId("car_id")->nullable()->constrained('cars')->onDelete('cascade');
    // $table->tinyInteger('active')->default(0);
    // $table->string('status')->nullable();

    public function save(Request $request){
        $validator = Validator::make($request->all(), [
            'phone' => 'required',
            'username' => 'required',
            'car_id' => 'required',
        ]);
        if ($validator->fails()) {
            $response = [
                'success' => false,
                'message' => 'Validation Error.', $validator->errors(),
                'status'=> 500
            ];
            return response()->json($response, 404);
        }

        $data = Booking::create($request->all());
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

        $data = Booking::find($request->id);
        if($data && $data->car_id && $data->car_id !=null){
            $car = Car::where('id',$data->car_id)->first();
            $data->car = $car;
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
        $data = Booking::find($request->id)->update($request->all());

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
        $data = Booking::find($request->id);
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
        $data = Booking::all();
        foreach($data as $loop){
            // if($loop && $loop->cate_id && $loop->cate_id !=null){
            //     $ids = explode(',',$loop->cate_id);
            //     $cats = Category::WhereIn('id',$ids)->get();
            //     $loop->web_cates_data = $cats;
            // }
            if($loop && $loop->car_id && $loop->car_id !=null){
                $loop->car = Car::find($loop->car_id);
            }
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
