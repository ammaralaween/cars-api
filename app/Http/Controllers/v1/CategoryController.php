<?php

namespace App\Http\Controllers\v1;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Category;
use App\Models\FreelacerService;
use App\Models\Settings;
use Validator;
use DB;
class CategoryController extends Controller
{
    public function save(Request $request){
        $validator = Validator::make($request->all(), [
            'name' => 'required',
            'cover' => 'required',
        ]);
        if ($validator->fails()) {
            $response = [
                'success' => false,
                'message' => 'Validation Error.', $validator->errors(),
                'status'=> 500
            ];
            return response()->json($response, 404);
        }

        $data = Category::create($request->all());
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

        $data = Category::find($request->id);
        if($data && $data->parent_id && $data->parent_id != null){
            $parentCategory= Category::find($data->parent_id);
            if(isset($parentCategory)){
                $data->parent_name = $parentCategory->name;
            }else{
                $data->parent_name = 'NA';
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
        $data = Category::find($request->id)->update($request->all());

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
        $data = Category::find($request->id);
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
        $data = Category::all();
        if (is_null($data)) {
            $response = [
                'success' => false,
                'message' => 'Data not found.',
                'status' => 404
            ];
            return response()->json($response, 404);
        }

        foreach($data as $loop){
            if($loop && $loop->parent_id && $loop->parent_id != null){
                $parentCategory= Category::find($loop->parent_id);
                if(isset($parentCategory)){
                    $loop->parent_name = $parentCategory->name;
                }else{
                    $loop->parent_name = 'NA';
                }
            }
        }

        $response = [
            'data'=>$data,
            'success' => true,
            'status' => 200,
        ];
        return response()->json($response, 200);
    }

    public function getCategoryServices(Request $request){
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

        $searchQuery = Settings::select('allowDistance','searchResultKind')->first();
        if($searchQuery->searchResultKind == 1){
            $earth_dm = 3959; // miles
            $distanceType = 'miles';
        }else{
            $earth_dm = 6371; // km
            $distanceType = 'km';
        }
        $allowDistance = (int)$searchQuery->allowDistance;

        // todo where service's provider location is < 5 km sorted by distance
        $lat = $request->lat;
        $lng = $request->lng;
        if (!isset($lat)){
        //   $lat = 12312312;
        //   $lng = 21313213;
        //   $allowDistance  = 9999999999;
        }
        
        // \DB::enableQueryLog();
        if(isset($request->parent_id)){  // NOT USED
            // $data = FreelacerService::where('cate_id',$request->id)->where('parent_id', $request->parent_id)->get();
        }else{
            // $data = FreelacerService::where('cate_id',$request->id)->get();
            /*
            $data = FreelacerService::select(DB::raw('*, ( '.$values.' * acos( cos( radians('.$lat.') ) * cos( radians( lat ) ) * cos( radians( lng ) - radians('.$lng.') ) + sin( radians('.$lat.') ) * sin( radians( lat ) ) ) ) AS distance'))
                ->having('distance', '<', (int)$searchQuery->allowDistance)
                ->orderBy('distance' , 'ASC')
                ->where('cate_id',$request->id)
                ->get();
                */

            $data = FreelacerService::where('cate_id',$request->id)
            ->whereHas('providers', function ($query) use($earth_dm, $lat, $lng, $distanceType, $allowDistance) {
                $query->select(DB::raw('* ,( '.$earth_dm.' * acos( cos( radians('.$lat.') ) * cos( radians( freelacer.lat ) ) * cos( radians( freelacer.lng ) - radians('.$lng.') ) + sin( radians('.$lat.') ) * sin( radians( freelacer.lat ) ) ) ) AS distance'))
                ->having('distance', '<', $allowDistance)
                ->orderBy('distance' , 'ASC');
            })->get();

            // $data3 = FreelacerService::where('cate_id',$request->id)
            // ->Where("is_sub_category", "1")
            // ->get();

            // $data = $data->merge($data3);

            $data2 = Category::where('parent_id',$request->id)
            ->orWhere('id', $request->id) // used to display main category as heading of subcategories screen in application
            ->get();
            foreach($data2 as $loop){
                if($loop){
                    $loop->is_sub_category = 1;
                    $loop->cate_id = $request->id;
                    $loop->parent_id = null;
                }
            }

            $data = $data->merge($data2);

        }
        // \Illuminate\Support\Facades\Log::info("data  : " . print_r($data, true));

        foreach($data as $loop){
            if($loop && $loop->cate_id && $loop->cate_id !=null){
                $cats = Category::where('id',$loop->cate_id)->first();
                $loop->web_cates_data = $cats;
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

    public function getCategoryServices_old_deprecated(Request $request){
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

        $searchQuery = Settings::select('allowDistance','searchResultKind')->first();
        if($searchQuery->searchResultKind == 1){
            $earth_dm = 3959; // miles
            $distanceType = 'miles';
        }else{
            $earth_dm = 6371; // km
            $distanceType = 'km';
        }
        $allowDistance = (int)$searchQuery->allowDistance;

        // todo where service's provider location is < 5 km sorted by distance
        $lat = $request->lat;
        $lng = $request->lng;
        if (!isset($lat)){
        //   $lat = 12312312;
        //   $lng = 21313213;
        //   $allowDistance  = 9999999999;
        }
        
        // \DB::enableQueryLog();
        if(isset($request->parent_id)){  // NOT USED
            // $data = FreelacerService::where('cate_id',$request->id)->where('parent_id', $request->parent_id)->get();
        }else{
            // $data = FreelacerService::where('cate_id',$request->id)->get();
            /*
            $data = FreelacerService::select(DB::raw('*, ( '.$values.' * acos( cos( radians('.$lat.') ) * cos( radians( lat ) ) * cos( radians( lng ) - radians('.$lng.') ) + sin( radians('.$lat.') ) * sin( radians( lat ) ) ) ) AS distance'))
                ->having('distance', '<', (int)$searchQuery->allowDistance)
                ->orderBy('distance' , 'ASC')
                ->where('cate_id',$request->id)
                ->get();
                */

            $data = FreelacerService::where('cate_id',$request->id)
            ->whereHas('providers', function ($query) use($earth_dm, $lat, $lng, $distanceType, $allowDistance) {
                $query->select(DB::raw('* ,( '.$earth_dm.' * acos( cos( radians('.$lat.') ) * cos( radians( freelacer.lat ) ) * cos( radians( freelacer.lng ) - radians('.$lng.') ) + sin( radians('.$lat.') ) * sin( radians( freelacer.lat ) ) ) ) AS distance'))
                ->having('distance', '<', $allowDistance)
                ->orderBy('distance' , 'ASC');
            })->get();

            $data2 = FreelacerService::where('cate_id',$request->id)
            ->Where("is_sub_category", "1")
            ->get();

            $data = $data->merge($data2);
        }
        // \Illuminate\Support\Facades\Log::info("data  : " . print_r($data, true));

        foreach($data as $loop){
            if($loop && $loop->cate_id && $loop->cate_id !=null){
                $cats = Category::where('id',$loop->cate_id)->first();
                $loop->web_cates_data = $cats;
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

    public function getActiveItem(Request $request){
        $data = Category::where('status',1)->get();
        if($data && $data->parent_id && $data->parent_id != null){
            $parentCategory= Category::find($data->parent_id);
            if(isset($parentCategory)){
                $data->parent_name = $parentCategory->name;
            }else{
                $data->parent_name = 'NA';
            }
        }

        $response = [
            'data'=>$data,
            'success' => true,
            'status' => 200,
        ];
        return response()->json($response, 200);
    }

    public function importData(Request $request){
        $request->validate([
            "csv_file" => "required",
        ]);
        $file = $request->file("csv_file");
        $csvData = file_get_contents($file);
        $rows = array_map("str_getcsv", explode("\n", $csvData));
        $header = array_shift($rows);
        foreach ($rows as $row) {
            if (isset($row[0])) {
                if ($row[0] != "") {

                    if(count($header) == count($row)){
                        $row = array_combine($header, $row);
                        $insertInfo =  array(
                            'id' => $row['id'],
                            'name' => $row['name'],
                            'cover' => $row['cover'],
                            'status' => $row['status'],
                        );
                        $checkLead  =  Category::where("id", "=", $row["id"])->first();
                        if (!is_null($checkLead)) {
                            DB::table('category')->where("id", "=", $row["id"])->update($insertInfo);
                        }
                        else {
                            DB::table('category')->insert($insertInfo);
                        }
                    }
                }
            }
        }
        $response = [
            'data'=>'Done',
            'success' => true,
            'status' => 200,
        ];
        return response()->json($response, 200);
    }
}
