<?php

namespace App\Http\Controllers\v1;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Appointments;
use App\Models\AppointmentItem;
use App\Models\AppointmentBid;
use App\Models\AppointmentBidItem;
use App\Models\Freelancer;
use App\Models\User;
use App\Models\Settings;
use App\Models\FreelacerService;
use Carbon\Carbon;
use Illuminate\Support\Facades\Mail;
use Validator;
use DB;
class AppointmentsController extends Controller
{
    public function save(Request $request){
        $validator = Validator::make($request->all(), [
            'uid' => 'required',
            // 'freelancer_id' => 'required',
            'order_to' => 'required',
            'address' => 'required',
            'items' => 'required',
            'save_date' => 'required',
            'slot' => 'required',
            'coupon_id' => 'required',
            'coupon' => 'required',
            'discount' => 'required',
            'total' => 'required',
            'serviceTax' => 'required',
            'grand_total' => 'required',
            'pay_method' => 'required',
            'paid' => 'required',
            'wallet_used' => 'required',
            'wallet_price' => 'required',
            'notes' => 'required',
            'status' => 'required',
            'distance_cost'=>'required'
        ]);
        if ($validator->fails()) {
            $response = [
                'success' => false,
                'message' => 'Validation Error.', $validator->errors(),
                'status'=> 500
            ];
            return response()->json($response, 404);
        }

        $data = Appointments::create($request->all());

        $data->freelancer_id = null;

        // create appointment items
        if(isset($data->items)){
            $itemsArray = json_decode($data->items);
            if(isset($itemsArray) && count($itemsArray) > 0){
                $toSaveArray = [];
                foreach($itemsArray as $item){
                    $appointmentItem = new AppointmentItem();
                    $appointmentItem->amount = isset($item->amount) ? $item->amount : 0 ;
                    $appointmentItem->price = isset($item->price) ? $item->price : 0 ;
                    $appointmentItem->appointment_id = $data->id ;
                    $appointmentItem->service_id = $item->id;
                    array_push($toSaveArray ,$appointmentItem);
                }
                $data->items()->saveMany($toSaveArray);
            }
        }

        // add lat and lng from address
        if(isset($data->address)){
            $address = json_decode($data->address);
            if(isset($address)){
                $data->lat = $address->lat;
                $data->lng = $address->lng;
            }
        }

        $data->save();

        if (is_null($data)) {
            $response = [
                'data'=>$data,
                'message' => 'error',
                'status' => 500,
            ];
            return response()->json($response, 200);
        }

        $this->createBid($data);

        /**
         *  send notification to all providers that have one at least of the items
         */
        $itemsArray = json_decode($data->items);
         if(isset($itemsArray) && count($itemsArray) > 0){
            $itemIds_arr = [];
            foreach($itemsArray as $item){
                array_push($itemIds_arr, $item->id);
            }

            //todo 
            // add location factor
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

            $freelancersUIds = Freelancer::select(DB::raw('* ,( '.$earth_dm.' * acos( cos( radians('.$lat.') ) * cos( radians( lat ) ) * cos( radians( lng ) - radians('.$lng.') ) + sin( radians('.$lat.') ) * sin( radians( lat ) ) ) ) AS distance'))
            ->having('distance', '<', $allowDistance)
            ->orderBy('distance' , 'ASC')
            ->whereHas('services', function($q) use($itemIds_arr) {
                $q->whereIn('services.id', $itemIds_arr);
              })->pluck('uid');
            //   \Illuminate\Support\Facades\Log::info("freelancersIds length : " . count($freelancersUIds));
            //   \Illuminate\Support\Facades\Log::info("freelancersIds : " . print_r($freelancersUIds, true));

            $fcm_tokens_list = User::whereIn("id", $freelancersUIds)->pluck("fcm_token")->toArray();
            // \Illuminate\Support\Facades\Log::info("fcm_tokens_list  : " . print_r($fcm_tokens_list, true));

            $data_arr = [
                "type" => "price_request",
                "appointment_id" => $data->id
            ];
    
            $notification_arr = [
                "title" => "daleili",
                "body" => "You have received new Price Request..",  
                //"click_action" => "https://google.com"
            ];
    
            $this->sendNotification($fcm_tokens_list, $notification_arr, $data_arr );
        }
        /**
         * end send notification
         */

        if($request && $request->wallet_used == 1){
            $redeemer = User::where('id',$request->uid)->first();
            $redeemer->withdraw($request->wallet_price);
        }
        $this->sendMail($data->id);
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

        // $data = Appointments::find($request->id);
        $data = Appointments::where('id',$request->id)->with("bids.items")->orderBy('id','desc')->first(); // bids.items.provider

        if (is_null($data)) {
            $response = [
                'success' => false,
                'message' => 'Data not found.',
                'status' => 404
            ];
            return response()->json($response, 404);
        }

        // todo rewrite appointment provider

        if($data && $data->freelancer_id && $data->freelancer_id !=null){
            $freelancers = Freelancer::where('uid',$data->freelancer_id)->first();
            $userInfo = User::where('id',$data->freelancer_id)->first();
            if(isset($freelancers) && isset($userInfo)){
                $data->freelancer = $freelancers;
                $data->freelancer->email= $userInfo->email;
                $data->freelancer->mobile= $userInfo->mobile;
            }
        }

        // set provider data item
        if(isset($data->bids) && count($data->bids) > 0){
            \Illuminate\Support\Facades\Log::info("1a");

            $bidData = $data->bids[0];
            foreach($bidData->items as $bidItem){
                \Illuminate\Support\Facades\Log::info("1b");

                $providerData = Freelancer::where('uid',$bidItem->provider_id)->first();
                $userInfo = User::where('id',$bidItem->provider_id)->first();
                if(isset($providerData) && isset( $userInfo)){
                    \Illuminate\Support\Facades\Log::info("1c");

                    $bidItem->provider = $providerData;
                    $bidItem->provider['email']= $userInfo->email;
                    $bidItem->provider['mobile']= $userInfo->mobile;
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

    public function getByUID(Request $request){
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

        $data = Appointments::where('uid',$request->id)->with("bids.items")->orderBy('id','desc')->get(); // bids.items.provider
        foreach($data as $loop){
            if($loop && $loop->freelancer_id && $loop->freelancer_id !=null){
                $freelancers = Freelancer::where('uid',$loop->freelancer_id)->first();
                $userInfo = User::where('id',$loop->freelancer_id)->first();
                if(isset($freelancers) && isset( $userInfo)){
                    $loop->freelancer = $freelancers;
                    $loop->freelancer['email']= $userInfo->email;
                    $loop->freelancer['mobile']= $userInfo->mobile;
                }else{
                    // $loop->freelancer = "";
                    // $loop->freelancer['email']= "gmail";
                    // $loop->freelancer['mobile']= "012";
                }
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

        // set provider data item
        if(isset($data->bids) && count($data->bids) > 0){
            $bidData = $data->bids[0];
            foreach($bidData->items as $bidItem){
                $providerData = Freelancer::where('uid',$bidItem->provider_id)->first();
                $userInfo = User::where('id',$bidItem->provider_id)->first();
                if(isset($providerData) && isset( $userInfo)){
                    $bidItem->provider = $providerData;
                    $bidItem->provider['email']= $userInfo->email;
                    $bidItem->provider['mobile']= $userInfo->mobile;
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

    public function getDetails(Request $request){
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

        $data = Appointments::where('id',$request->id)->with("bids.items")->first(); //bids.items
        if($data && $data->uid && $data->uid !=null){
            $data->userInfo = User::where('id',$data->uid)->first();
        }

        // set provider data item
        if(isset($data->bids) && count($data->bids) > 0){
            $bidData = $data->bids[0];
            foreach($bidData->items as $bidItem){
                $providerData = Freelancer::where('uid',$bidItem->provider_id)->first();
                $userInfo = User::where('id',$bidItem->provider_id)->first();
                if(isset($providerData) && isset( $userInfo)){
                    $bidItem->provider = $providerData;
                    $bidItem->provider['email']= $userInfo->email;
                    $bidItem->provider['mobile']= $userInfo->mobile;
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

    public function getDetailAdmin(Request $request){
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

        $data = Appointments::where('id',$request->id)->first();
        $freelancers = Freelancer::where('uid',$data->freelancer_id)->first();
        $data->freelancer = $freelancers;
        $userInfo = User::where('id',$data->freelancer_id)->first();
        if($data && $data->freelancer && $data->freelancer !=null){
            $data->freelancer->email= $userInfo->email;
            $data->freelancer->mobile= $userInfo->mobile;
        }
        $data->userInfo = User::where('id',$data->uid)->first();

        $response = [
            'data'=>$data,
            'success' => true,
            'status' => 200,
        ];
        return response()->json($response, 200);
    }

    public function getByAvailablePriceRequests_provider_NOTUSED(Request $request){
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

        // todo get by status , and somr items is exist in provider services
        
/*
        $freelancersUIds = Appointments::where('status', 0)->whereHas('services', function($q) use($itemIds_arr) {
            $q->whereIn('services.id', $itemIds_arr);
          })->pluck('uid');

        $itemsArray = json_decode($data->items);
         if(isset($itemsArray) && count($itemsArray) > 0){
            $itemIds_arr = [];
            foreach($itemsArray as $item){
                array_push($itemIds_arr, $item->id);
            }

        $data = Appointments::where('status', 0)->orderBy('id','desc')->get();
        $freelancersUIds = Freelancer::whereHas('services', function($q) use($itemIds_arr) {
            $q->whereIn('services.id', $itemIds_arr);
          })->pluck('uid');
        // \Illuminate\Support\Facades\Log::info("freelancersIds length : " . count($freelancersUIds));

        $fcm_tokens_list = User::whereIn("id", $freelancersUIds)->pluck("fcm_token")->toArray();

        foreach($data as $loop){
            if($loop && $loop->uid && $loop->uid !=null){
                $loop->userInfo = User::where('id',$loop->uid)->first();
            }
        }*/
        $data = Appointments::where('status', 0)->orderBy('id','desc')->get();

        $response = [
            'data'=>$data,
            'success' => true,
            'status' => 200,
        ];
        return response()->json($response, 200);
    }

    public function getByFreelancers(Request $request){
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

        $data = Appointments::where('freelancer_id',$request->id)->orderBy('id','desc')->get();

        foreach($data as $loop){
            if($loop && $loop->uid && $loop->uid !=null){
                $loop->userInfo = User::where('id',$loop->uid)->first();
            }
        }

         /**
         *  GET APPOINTMENTS THAT HAS items in provider
         */

         $provider = Freelancer::where('uid', $request->id)->first();

         if(isset($provider)){
            $provider_id = $provider->id;
            $providerServicesIds = FreelacerService::whereHas('providers', function($q) use($provider_id) {
                $q->where('provider_id', $provider_id);
              })->pluck('id');

              //todo 
            // add location factor
            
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
            $lat = $provider->lat;
            $lng = $provider->lng;

            $requests = Appointments::
            select(DB::raw('* ,( '.$earth_dm.' * acos( cos( radians('.$lat.') ) * cos( radians( lat ) ) * cos( radians( lng ) - radians('.$lng.') ) + sin( radians('.$lat.') ) * sin( radians( lat ) ) ) ) AS distance'))
                ->having('distance', '<', $allowDistance)
                ->orderBy('distance' , 'ASC')
                ->
                whereHas('items', function($q) use($providerServicesIds) {
                    $q->whereIn('service_id', $providerServicesIds);
                })
                ->where('status', 0)
                ->orderBy('id','desc')
                ->get();
                // ->pluck('id');

                \Illuminate\Support\Facades\Log::info("requests length : " . count($requests));
                \Illuminate\Support\Facades\Log::info("requests : " . print_r($requests, true));


            if (isset($requests) && count($requests) > 0){
                $data = $data->merge($requests);
            }

         }

        //  $requests = Appointments::select


        //  $requests = Appointments::select(DB::raw('* ,( '.$earth_dm.' * acos( cos( radians('.$lat.') ) * cos( radians( lat ) ) * cos( radians( lng ) - radians('.$lng.') ) + sin( radians('.$lat.') ) * sin( radians( lat ) ) ) ) AS distance'))
        //     ->having('distance', '<', $allowDistance)
        //     ->orderBy('distance' , 'ASC')
        //     ->whereHas('services', function($q) use($providerServicesIds) {
        //         $q->whereIn('services.id', $providerServicesIds);
        //       })->pluck('uid');
        //       \Illuminate\Support\Facades\Log::info("freelancersIds length : " . count($freelancersUIds));
        //       \Illuminate\Support\Facades\Log::info("freelancersIds : " . print_r($freelancersUIds, true));

        //  items row
        // [{"id":41,"uid":1,"cate_id":30,"parent_id":40,"name":"Cement","cover":"fL5qnQ1IqpIdd5OpKUtmdTz4k18sh1vQNypohWKa.png","duration":0.0,"price":0.0,"off":0.0,"discount":0.0,"descriptions":"Its a building ingredient used in building.","notes":"","images":null,"extra_field":"NA","status":1,"amount":1,"isChecked":true,"web_cates_data":{"id":30,"name":"Cement","cover":"uvFaoXT2gXLjVeeup6MZTT3l7OoT9aFwHQH5aoqs.png","extra_field":null,"status":1}}]
        // todo 
        /*
        $itemsArray = json_decode($data->items);
         if(isset($itemsArray) && count($itemsArray) > 0){
            $itemIds_arr = [];
            foreach($itemsArray as $item){
                array_push($itemIds_arr, $item->id);
            }

            //todo 
            // add location factor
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

            $freelancersUIds = Freelancer::select(DB::raw('* ,( '.$earth_dm.' * acos( cos( radians('.$lat.') ) * cos( radians( lat ) ) * cos( radians( lng ) - radians('.$lng.') ) + sin( radians('.$lat.') ) * sin( radians( lat ) ) ) ) AS distance'))
            ->having('distance', '<', $allowDistance)
            ->orderBy('distance' , 'ASC')
            ->whereHas('services', function($q) use($itemIds_arr) {
                $q->whereIn('services.id', $itemIds_arr);
              })->pluck('uid');
              \Illuminate\Support\Facades\Log::info("freelancersIds length : " . count($freelancersUIds));
              \Illuminate\Support\Facades\Log::info("freelancersIds : " . print_r($freelancersUIds, true));

            $fcm_tokens_list = User::whereIn("id", $freelancersUIds)->pluck("fcm_token")->toArray();
            // \Illuminate\Support\Facades\Log::info("fcm_tokens_list  : " . print_r($fcm_tokens_list, true));

            $data_arr = [
                "type" => "price_request",
                "appointment_id" => $data->id
            ];
    
            $notification_arr = [
                "title" => "daleili",
                "body" => "You have received new Price Request..",  
                //"click_action" => "https://google.com"
            ];
    
            $this->sendNotification($fcm_tokens_list, $notification_arr, $data_arr );
        }
        */
        /**
         * end send notification
         */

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
        
        $data = Appointments::find($request->id)->update($request->all());

        if (is_null($data)) {
            $response = [
                'success' => false,
                'message' => 'Data not found.',
                'status' => 404
            ];
            return response()->json($response, 404);
        }

        // if cancelled delete its bid
        $appointment = Appointments::find($request->id);
        if(isset($appointment) && ($appointment->status == 5)){
            $bid = AppointmentBid::where("appointment_id" , $appointment->id)->first();
            if (isset($bid)) {
                $bid->delete();
            }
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
        $data = Appointments::find($request->id);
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
        $data = Appointments::orderBy('id','desc')->get();
        foreach($data as $loop){
            if($loop && $loop->uid && $loop->uid !=null){
                $loop->userInfo = User::where('id',$loop->uid)->first();
            }

            if($loop && $loop->freelancer_id && $loop->freelancer_id !=null){
                $loop->freelancerInfo = User::where('id',$loop->freelancer_id)->first();
            }
        }

        $response = [
            'data'=>$data,
            'success' => true,
            'status' => 200,
        ];
        return response()->json($response, 200);
    }

    public function getStats(Request $request){
        $validator = Validator::make($request->all(), [
            'id' => 'required',
            'month'=>'required',
            'year'=>'required'
        ]);
        if ($validator->fails()) {
            $response = [
                'success' => false,
                'message' => 'Validation Error.', $validator->errors(),
                'status'=> 500
            ];
            return response()->json($response, 404);
        }

        $monthData = Appointments::select(\DB::raw("COUNT(*) as count"), \DB::raw("DATE(save_date) as day_name"), \DB::raw("DATE(save_date) as day"),\DB::raw('SUM(grand_total) AS total'))
            ->whereMonth('save_date', $request->month)
            ->whereYear('save_date', $request->year)
            ->groupBy('day_name','day')
            ->orderBy('day')
            ->where('freelancer_id',$request->id)
            ->get();

        $monthResponse = [];
        foreach($monthData as $row) {
            $monthResponse['label'][] = date('l, d',strtotime($row->day_name));
            $monthResponse['data'][] = (int) $row->count;
            $monthResponse['total'][] = (int) $row->total;
        }
        if(isset($monthData) && count($monthData)>0){
            $response = [
                'data'=>$monthData,
                'chart' => $monthResponse,
                'success' => true,
                'status' => 200,
            ];
            return response()->json($response, 200);
        }else{
            $response = [
                'data'=>[],
                'chart' => [],
                'success' => false,
                'status' => 200
            ];
            return response()->json($response, 200);
        }
    }

    public function getMonthsStats(Request $request){
        $validator = Validator::make($request->all(), [
            'id' => 'required',
            'year'=>'required'
        ]);
        if ($validator->fails()) {
            $response = [
                'success' => false,
                'message' => 'Validation Error.', $validator->errors(),
                'status'=> 500
            ];
            return response()->json($response, 404);
        }

        $monthData = Appointments::select(\DB::raw("COUNT(*) as count"), \DB::raw("MONTH(save_date) as day_name"), \DB::raw("MONTH(save_date) as day"),\DB::raw('SUM(grand_total) AS total'))
            ->whereYear('save_date', $request->year)
            ->groupBy('day_name','day')
            ->orderBy('day')
            ->where('freelancer_id',$request->id)
            ->get();

        $monthResponse = [];
        foreach($monthData as $row) {
            $monthResponse['label'][] = date('F', mktime(0, 0, 0, $row->day_name, 10));
            $monthResponse['data'][] = (int) $row->count;
            $monthResponse['total'][] = (int) $row->total;
        }
        if(isset($monthData) && count($monthData)>0){
            $response = [
                'data'=>$monthData,
                'chart' => $monthResponse,
                'success' => true,
                'status' => 200,
            ];
            return response()->json($response, 200);
        }else{
            $response = [
                'data'=>[],
                'chart' => [],
                'success' => false,
                'status' => 200
            ];
            return response()->json($response, 200);
        }
    }

    public function getAllStats(Request $request){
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

        $monthData = Appointments::select(\DB::raw("COUNT(*) as count"), \DB::raw("YEAR(save_date) as day_name"), \DB::raw("YEAR(save_date) as day"),\DB::raw('SUM(grand_total) AS total'))
            ->groupBy('day_name','day')
            ->orderBy('day')
            ->where('freelancer_id',$request->id)
            ->get();

        $monthResponse = [];
        foreach($monthData as $row) {
            $monthResponse['label'][] = date('Y', strtotime($row->day_name));
            $monthResponse['data'][] = (int) $row->count;
            $monthResponse['total'][] = (int) $row->total;
        }
        if(isset($monthData) && count($monthData)>0){
            $response = [
                'data'=>$monthData,
                'chart' => $monthResponse,
                'success' => true,
                'status' => 200,
            ];
            return response()->json($response, 200);
        }else{
            $response = [
                'data'=>[],
                'chart' => [],
                'success' => false,
                'status' => 200
            ];
            return response()->json($response, 200);
        }
    }

    public function getAppointmentsStats(Request $request){
        $validator = Validator::make($request->all(), [
            'id'     => 'required',
            'from'     => 'required',
            'to'     => 'required',
        ]);
        if ($validator->fails()) {
            $response = [
                'success' => false,
                'message' => 'Validation Error.', $validator->errors(),
                'status'=> 500
            ];
            return response()->json($response, 404);
        }
        $from = date($request->from);
        $to = date($request->to);
        $data = Appointments::whereRaw('FIND_IN_SET("'.$request->id.'",freelancer_id)')->whereBetween('save_date',[$from, $to])->where('status',4)->orderBy('id','desc')->get();
        $commission = DB::table('commission')->select('rate')->where('freelancer_id',$request->id)->first();
        $response = [
            'data'=>$data,
            'commission'=>$commission,
            'success' => true,
            'status' => 200,
        ];
        return response()->json($response, 200);
    }

    public function printInvoice(Request $request){

        $validator = Validator::make($request->all(), [
            'id'     => 'required',
            'token'     => 'required',
        ]);
        if ($validator->fails()) {
            $response = [
                'success' => false,
                'message' => 'Validation Error.', $validator->errors(),
                'status'=> 500
            ];
            return response()->json($response, 404);
        }
        try {
            $data = DB::table('appointments')
            ->select('appointments.*','users.first_name as user_first_name','users.last_name as user_last_name','users.cover as user_cover','users.fcm_token as user_fcm_token','users.mobile as user_mobile','users.email as user_email')
            ->join('users', 'appointments.uid', '=', 'users.id')
            ->where('appointments.id',$request->id)
            ->first();
            $general = Settings::first();
            $addres ='';
            $compressed = json_decode($data->address);
            $addres = $compressed->house .' '.$compressed->landmark .' '.$compressed->address .' '.$compressed->pincode;

            $data->items = json_decode($data->items);
            $general->social = json_decode($general->social);
            $response = [
                'data'=>$data,
                'email'=>$general->email,
                'general'=>$general,
                'delivery'=>$addres
            ];

            return view('printinvoice',$response);
        } catch (TokenExpiredException $e) {

            return response()->json(['error' => 'Session Expired.', 'status_code' => 401], 401);

        } catch (TokenInvalidException $e) {

            return response()->json(['error' => 'Token invalid.', 'status_code' => 401], 401);

        } catch (JWTException $e) {

            return response()->json(['token_absent' => $e->getMessage()], 401);

        }
    }

    public function sendMail($id){

        // return;
        
        $data = DB::table('appointments')
            ->select('appointments.*','users.first_name as user_first_name','users.last_name as user_last_name','users.cover as user_cover','users.fcm_token as user_fcm_token','users.mobile as user_mobile','users.email as user_email')
            ->join('users', 'appointments.uid', '=', 'users.id')
            ->where('appointments.id',$id)
            ->first();
            $general = Settings::first();
            $addres ='';
            $compressed = json_decode($data->address);
            $addres = $compressed->house .' '.$compressed->landmark .' '.$compressed->address .' '.$compressed->pincode;

            $data->items = json_decode($data->items);
            $general->social = json_decode($general->social);
            $response = [
                'data'=>$data,
                'email'=>$general->email,
                'general'=>$general,
                'delivery'=>$addres
            ];
            $mail = $data->user_email;
            $username = $data->user_first_name;
            $subject = 'Appointments Invoice';
            $mailTo = Mail::send('printinvoice',
            [
                'data'=>$data,
                'email'=>$general->email,
                'general'=>$general,
                'delivery'=>$addres
            ]
            , function($message) use($mail,$username,$subject,$general){
                $message->to($mail, $username)
                ->subject($subject);
                $message->from($general->email,$general->name);
            });
            // echo json_encode($data->items);
            // return view('printinvoice',$response);
        $response = [
            'data'=>true,
            'success' => true,
            'status' => 200,
        ];
        return response()->json($response, 200);
    }

    public function orderInvoice(Request $request){
        $validator = Validator::make($request->all(), [
            'id'     => 'required',
            'token'     => 'required',
        ]);
        if ($validator->fails()) {
            $response = [
                'success' => false,
                'message' => 'Validation Error.', $validator->errors(),
                'status'=> 500
            ];
            return response()->json($response, 404);
        }
        try {
            $data = DB::table('appointments')
            ->select('appointments.*','users.first_name as user_first_name','freelancer.first_name as freelancer_fname','freelancer.last_name as freelancer_lname',
            'freelancer.email as freelancer_email','freelancer.mobile as freelancer_mobile','users.last_name as user_last_name','users.cover as user_cover','users.fcm_token as user_fcm_token','users.mobile as user_mobile','users.email as user_email')
            ->join('users', 'appointments.uid', '=', 'users.id')
            ->join('users as freelancer', 'appointments.freelancer_id', '=', 'freelancer.id')
            ->where('appointments.id',$request->id)
            ->first();
            $general = Settings::first();
            $addres ='';
            $addres = json_decode($data->address);
            // $addres = $compressed->house .' '.$compressed->landmark .' '.$compressed->address .' '.$compressed->pincode;

            $data->items = json_decode($data->items);
            $general->social = json_decode($general->social);
            $paymentName  = [
                'NA',
                'COD',
                'Stripe',
                'PayPal',
                'Paytm',
                'Razorpay',
                'Instamojo',
                'Paystack',
                'Flutterwave'
            ];
            $data->pay_method = $paymentName[$data->pay_method];
            $response = [
                'data'=>$data,
                'email'=>$general->email,
                'general'=>$general,
                'delivery'=>$addres
            ];
            // echo json_encode($data);
            return view('appointment-invoice',$response);
        } catch (TokenExpiredException $e) {

            return response()->json(['error' => 'Session Expired.', 'status_code' => 401], 401);

        } catch (TokenInvalidException $e) {

            return response()->json(['error' => 'Token invalid.', 'status_code' => 401], 401);

        } catch (JWTException $e) {

            return response()->json(['token_absent' => $e->getMessage()], 401);

        }
    }

     /**
         * 
         * 
         * Bids Part
         * 
         * 
         */

         // created at the moment of create order
         public function createBid(Appointments $appointment){
            $bid = new AppointmentBid();
            $bid->price = $appointment->total;
            $bid->status = 1;
            $bid->user_id = $appointment->order_to;
            $bid->appointment_id = $appointment->id;
            $bid->address = $appointment->address;
     
            $appointment->bids()->save($bid);
         }

         // create bid item from providers
         public function sendBidItem(Request $request){

            $bid = AppointmentBid::find($request->bid_id);
            if (is_null($bid)) {
                $response = [
                    'success' => false,
                    'message' => 'Order is no longer existed.',
                    'status' => 404
                ];
                return response()->json($response, 404);
            }

            $appointment = Appointments::find($bid->appointment_id);
            if($appointment->status != 0){
                $response = [
                    'success' => false,
                    'message' => 'Order is no longer existed.',
                    'status' => 404
                ];
                return response()->json($response, 404);
            }

            // get bid item and replace its price if exist (only one product)
            $item = AppointmentBidItem::where("provider_id", $request->provider_id)->where("bid_id", $request->bid_id)->first();

            if(!isset($item)){
                $item = new AppointmentBidItem();
            }
            $item->price = $request->price;
            $item->status = 1;
            $item->user_id = $bid->user_id;
            $item->provider_id = $request->provider_id;
            $item->notes = $request->notes;
            $item->bid_id = $bid->bid_id;
     
            $bid->items()->save($item);
         }

         public function updateBidItemStatus(Request $request){

            $bidItem = AppointmentBidItem::find($request->bidItemId);
            if (is_null($bidItem)) {
                $response = [
                    'success' => false,
                    'message' => 'Data not found.',
                    'status' => 404
                ];
                return response()->json($response, 404);
            }

            if($request->status == "accept"){
                $bid = AppointmentBid::find($bidItem->bid_id);
                $appointment = Appointments::find($bid->appointment_id);
                // $appointment->total = $bidItem->price;
                $appointment->grand_total = $bidItem->price;
                $appointment->freelancer_id = $bidItem->provider_id;
                $appointment->status = 1;
                // todo total etc data
                //change status of appointment

                $appointment->save();

                // todo
                // delete bid with all its items
                $bid = AppointmentBid::find($bidItem->bid_id);
                $bid->delete();

            }else{
                $bidItem->delete();
            }
         }
/* not used
         // create bid item from providers
         public function getBidItemsByOrder(Request $request){

            $bid = AppointmentBid::find($request->appointmentBid_id);
            if (is_null($bid)) {
                $response = [
                    'success' => false,
                    'message' => 'Data not found.',
                    'status' => 404
                ];
                return response()->json($response, 404);
            }

            return $bid->items();
         }

         // create bid item from providers
         public function getBidItemsByProvider(Request $request){

            $bid = AppointmentBid::find($request->appointmentBid_id);
            if (is_null($bid)) {
                $response = [
                    'success' => false,
                    'message' => 'Data not found.',
                    'status' => 404
                ];
                return response()->json($response, 404);
            }

            return $bid->items()
            ->where("provider_id", $request->provider_id);
         }
         */



   public function sendNotification($tokens, $notificationArr, $dataArr ){
    try {
        // $validator = Validator::make($request->all(), [
        //     'title' => 'required',
        //     'message' => 'required',
        //     'id' => 'required',
        // ]);
        // if ($validator->fails()) {
        //     $response = [
        //         'success' => false,
        //         'message' => 'Validation Error.', $validator->errors(),
        //         'status'=> 500
        //     ];
        //     return response()->json($response, 404);
        // }

        $data = DB::table('settings')
        ->select('*')->first();
        if (is_null($data)) {
            $response = [
                'data' => false,
                'message' => 'Data not found.',
                'status' => 404
            ];
            return response()->json($response, 200);
        }
        $header = array();
        $header[] = 'Content-type: application/json';
        $header[] = 'Authorization: key=' . $data->fcm_token;
        // $userFCM = DB::table('users')->where('id',2)->select('*')->first();
        // $tokens = [$userFCM->fcm_token];
        $payload = [
            // 'to' => $userFCM->fcm_token,
            "registration_ids" => $tokens,
            'priority'=>'high',
            'notification' => [
              'title' => $notificationArr['title'],
              'body' => $notificationArr['body'],
              "sound" => "wave.wav",
              "channelId"=>"fcm_default_channel"
            ],
            'data' => $dataArr,
            'android'=>[
                'notification'=>[
                    "sound" => "wave.wav",
                    "defaultSound"=>true,
                    "channelId"=>"fcm_default_channel"
                ]
            ]
          ];

        $crl = curl_init();
        curl_setopt($crl, CURLOPT_HTTPHEADER, $header);
        curl_setopt($crl, CURLOPT_POST,true);
            curl_setopt($crl, CURLOPT_URL, 'https://fcm.googleapis.com/fcm/send');
        curl_setopt($crl, CURLOPT_POSTFIELDS, json_encode( $payload ) );

        curl_setopt($crl, CURLOPT_RETURNTRANSFER, true );

        $rest = curl_exec($crl);
        if ($rest === false) {
            return curl_error($crl);
        }
        curl_close($crl);
        return $rest;


    } catch (Exception $e) {
        return response()->json($e->getMessage(),200);
    }
}



}
