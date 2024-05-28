<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\v1\AuthController;

use App\Http\Controllers\v1\CarBrandsController;
use App\Http\Controllers\v1\CarModelsController;
use App\Http\Controllers\v1\CarCategoriesController;
use App\Http\Controllers\v1\CarColorsController;
use App\Http\Controllers\v1\CarsController;
use App\Http\Controllers\v1\FeaturesController;
use App\Http\Controllers\v1\BookingsController;
use App\Http\Controllers\v1\VideosController;
use App\Http\Controllers\v1\OrdersController;

use App\Http\Controllers\v1\PaymentsController;
use App\Http\Controllers\v1\AddressController;
use App\Http\Controllers\v1\PaytmPayController;
use App\Http\Controllers\v1\SettingsController;
use App\Http\Controllers\v1\AppointmentsController;
use App\Http\Controllers\v1\OffersController;
use App\Http\Controllers\v1\ProductOrdersController;
use App\Http\Controllers\v1\ProductReviewsController;
use App\Http\Controllers\v1\PagesController;
use App\Http\Controllers\v1\ReferralController;
use App\Http\Controllers\v1\ReferralCodesController;
use App\Http\Controllers\v1\ChatRoomsController;
use App\Http\Controllers\v1\ConversionsController;
use App\Http\Controllers\v1\OtpController;
use App\Http\Controllers\v1\ContactsController;
use App\Http\Controllers\v1\FreelancerRequestController;
use App\Http\Controllers\v1\FavouritesController;
use App\Http\Controllers\v1\CommissionController;
use App\Http\Controllers\v1\ComplaintsController;
use App\Http\Controllers\v1\BlogsController;
/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| is assigned the "api" middleware group. Enjoy building your API!
|
*/

Route::get('/', function () {
    return [
        'app' => 'Cars API by Welb',
        'version' => '1.0.0',
    ];
});

Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    return $request->user();
});

Route::prefix('/v1')->group(function () {
    Route::get('users/get_admin', [AuthController::class, 'get_admin']);
    Route::post('auth/login', [AuthController::class, 'login']);
    Route::post('auth/loginWithPhonePassword', [AuthController::class, 'loginWithPhonePassword']);
    Route::post('auth/verifyPhoneForFirebase', [AuthController::class, 'verifyPhoneForFirebase']);
    Route::post('otp/verifyPhone',[OtpController::class, 'verifyPhone'] );
    Route::post('auth/create_admin_account', [AuthController::class, 'create_admin_account']);
    Route::post('auth/loginWithMobileOtp', [AuthController::class, 'loginWithMobileOtp']);
    Route::post('auth/user_register', [AuthController::class, 'user_register']);
    Route::post('auth/adminLogin', [AuthController::class, 'adminLogin']);
    Route::post('uploadImage', [AuthController::class, 'uploadImage']);
    Route::post('uploadPdf', [AuthController::class, 'uploadPdf']);
    Route::post('auth/verifyEmailForReset', [AuthController::class, 'verifyEmailForReset']);
    Route::get('auth/firebaseauth', [AuthController::class, 'firebaseauth']);

    Route::get('brands/getAll', [CarBrandsController::class, 'getAll']);
    Route::get('models/getAll', [CarModelsController::class, 'getAll']);
    Route::get('categories/getAll', [CarCategoriesController::class, 'getAll']);
    Route::get('features/getAll', [FeaturesController::class, 'getAll']);
    Route::get('colors/getAll', [CarColorsController::class, 'getAll']);
    Route::get('cars/getAll', [CarsController::class, 'getAll']);
    Route::get('videos/getAll', [VideosController::class, 'getAll']);

    Route::post('models/getByBrandId', [CarModelsController::class, 'getByBrandId']);
    Route::post('categories/getByModelId', [CarCategoriesController::class, 'getByModelId']);
    Route::post('colors/getByCarId', [CarColorsController::class, 'getByCarId']);
    Route::post('cars/getByQuery', [CarsController::class, 'getByQuery']);
    Route::post('cars/calculateInstallment', [CarsController::class, 'calculateInstallment']);

    Route::post('cars/getById', [CarsController::class, 'getById']);

    Route::post('bookings/create', [BookingsController::class, 'save']);

    Route::group(['middleware' => ['jwt', 'jwt.auth']], function () {

        // Brands Routes
        Route::post('brands/create', [CarBrandsController::class, 'save']);
        Route::post('brands/update', [CarBrandsController::class, 'update']);
        Route::post('brands/destroy', [CarBrandsController::class, 'delete']);
        Route::post('brands/getById', [CarBrandsController::class, 'getById']);

        // Models Routes
        Route::post('models/create', [CarModelsController::class, 'save']);
        Route::post('models/update', [CarModelsController::class, 'update']);
        Route::post('models/destroy', [CarModelsController::class, 'delete']);
        Route::post('models/getById', [CarModelsController::class, 'getById']);

        // Categories Routes
        Route::post('categories/create', [CarCategoriesController::class, 'save']);
        Route::post('categories/update', [CarCategoriesController::class, 'update']);
        Route::post('categories/destroy', [CarCategoriesController::class, 'delete']);
        Route::post('categories/getById', [CarCategoriesController::class, 'getById']);

        // Features Routes
        Route::post('features/create', [FeaturesController::class, 'save']);
        Route::post('features/update', [FeaturesController::class, 'update']);
        Route::post('features/destroy', [FeaturesController::class, 'delete']);
        Route::post('features/getById', [FeaturesController::class, 'getById']);

        // Colors Routes
        Route::post('colors/create', [CarColorsController::class, 'save']);
        Route::post('colors/update', [CarColorsController::class, 'update']);
        Route::post('colors/destroy', [CarColorsController::class, 'delete']);
        Route::post('colors/getById', [CarColorsController::class, 'getById']);

        // Cars Routes
        Route::post('cars/create', [CarsController::class, 'save']);
        Route::post('cars/update', [CarsController::class, 'update']);
        Route::post('cars/destroy', [CarsController::class, 'delete']);

        // Bookings Routes
        Route::post('bookings/update', [BookingsController::class, 'update']);
        Route::post('bookings/destroy', [BookingsController::class, 'delete']);
        Route::get('bookings/getAll', [BookingsController::class, 'getAll']);
        Route::post('bookings/getById', [BookingsController::class, 'getById']);

        // Videos Routes
        Route::post('videos/create', [VideosController::class, 'save']);
        Route::post('videos/update', [VideosController::class, 'update']);
        Route::post('videos/destroy', [VideosController::class, 'delete']);
        Route::post('videos/getById', [VideosController::class, 'getById']);

        // orders Routes
        Route::get('orders/getAll', [OrdersController::class, 'getAll']);
        Route::post('orders/create', [OrdersController::class, 'save']);
        Route::post('orders/update', [OrdersController::class, 'update']);
        Route::post('orders/destroy', [OrdersController::class, 'delete']);
        Route::post('orders/getById', [OrdersController::class, 'getById']);


        Route::post('auth/user_logout', [AuthController::class, 'logout']);
        Route::post('auth/store_logout', [AuthController::class, 'logout']);

        Route::post('profile/getByID', [AuthController::class,'getByID']);
        Route::post('profile/update', [AuthController::class,'update']);
        Route::post('profile/getMyWalletBalance', [AuthController::class,'getMyWalletBalance']);
        Route::post('profile/getMyWallet', [AuthController::class,'getMyWallet']);
        Route::get('users/admins', [AuthController::class, 'admins']);
        Route::post('profile/update', [AuthController::class, 'update']);
        Route::post('users/adminNewAdmin', [AuthController::class, 'adminNewAdmin']);
        Route::post('users/deleteUser', [AuthController::class, 'delete']);
        Route::get('users/getAllUsers', [AuthController::class, 'getAllUsers']);
        Route::post('users/userInfoAdmin', [AuthController::class, 'getInfo']);

        Route::post('notification/sendToAllUsers', [AuthController::class, 'sendToAllUsers']);
        Route::post('notification/sendToUsers', [AuthController::class, 'sendToUsers']);
        Route::post('notification/sendToStores', [AuthController::class, 'sendToStores']);
        Route::post('notification/sendNotification', [AuthController::class, 'sendNotification']);

        Route::post('users/sendMailToUsers', [AuthController::class, 'sendMailToUsers']);
        Route::post('users/sendMailToAll', [AuthController::class, 'sendMailToAll']);
        Route::post('users/sendMailToStores', [AuthController::class, 'sendMailToStores']);

        // ADMIN Routes
        Route::post('cities/importData', [CitiesController::class, 'importData']);
        Route::post('category/importData', [CategoryController::class, 'importData']);

        Route::get('settings/getById', [SettingsController::class, 'getById']);
        Route::post('setttings/update', [SettingsController::class, 'update']);
        Route::post('setttings/save', [SettingsController::class, 'save']);

        Route::get('contacts/getAll',[ContactsController::class, 'getAll'] );
        Route::post('contacts/update',[ContactsController::class, 'update'] );
        Route::post('mails/replyContactForm',[ContactsController::class, 'replyContactForm']);

        // Blogs Routes
        Route::get('blogs/getAll', [BlogsController::class, 'getAll']);
        Route::post('blogs/create', [BlogsController::class, 'save']);
        Route::post('blogs/update', [BlogsController::class, 'update']);
        Route::post('blogs/destroy', [BlogsController::class, 'delete']);
        Route::post('blogs/getById', [BlogsController::class, 'getById']);

        // address Routes
        Route::post('address/save',[AddressController::class, 'save'] );
        Route::post('address/getById', [AddressController::class, 'getById']);
        Route::post('address/getByUID', [AddressController::class, 'getByUID']);
        Route::get('address/getAll', [AddressController::class, 'getAll']);
        Route::post('address/update', [AddressController::class, 'update']);
        Route::post('address/delete', [AddressController::class, 'delete']);


        // Offers Routes //

        Route::get('offers/getAll', [OffersController::class, 'getAll']);
        Route::get('offers/getStores', [OffersController::class, 'getStores']);
        Route::post('offers/create', [OffersController::class, 'save']);
        Route::post('offers/update', [OffersController::class, 'update']);
        Route::post('offers/destroy', [OffersController::class, 'delete']);
        Route::post('offers/getById', [OffersController::class, 'getById']);
        Route::post('offers/updateStatus', [OffersController::class, 'updateStatus']);


        // Pages Routes
        Route::post('pages/getById', [PagesController::class, 'getById']);
        Route::get('pages/getAll', [PagesController::class, 'getAllPages']);
        Route::post('pages/update', [PagesController::class, 'update']);

        Route::get('referral/getAll', [ReferralController::class, 'getAll']);
        Route::post('referral/save', [ReferralController::class, 'save']);
        Route::post('referral/update', [ReferralController::class, 'update']);

        Route::post('referral/redeemReferral', [ReferralController::class, 'redeemReferral']);
        Route::post('referralcode/getMyCode', [ReferralCodesController::class, 'getMyCode']);

        Route::post('chats/getChatRooms', [ChatRoomsController::class, 'getChatRooms']);
        Route::post('chats/createChatRooms', [ChatRoomsController::class, 'createChatRooms']);
        Route::post('chats/getChatListBUid', [ChatRoomsController::class, 'getChatListBUid']);
        Route::post('chats/getById', [ConversionsController::class, 'getById']);
        Route::post('chats/sendMessage', [ConversionsController::class, 'save']);

        Route::post('password/updateUserPasswordWithEmail', [AuthController::class, 'updateUserPasswordWithEmail']);

        Route::post('favourite/inMyList', [FavouritesController::class, 'inMyList']);
        Route::post('favourite/save', [FavouritesController::class, 'save']);
        Route::post('favourite/delete', [FavouritesController::class, 'delete']);

        Route::post('user/getMyFavList', [FreelancerController::class, 'getMyFavList']);

        // Complaints Routes
        Route::get('complaints/getAll',[ComplaintsController::class, 'getAll'] );
        Route::post('complaints/update',[ComplaintsController::class, 'update'] );
        Route::post('complaints/replyContactForm',[ComplaintsController::class, 'replyContactForm']);
        Route::post('complaints/registerNewComplaints', [ComplaintsController::class, 'save']);
    });


    Route::get('settings/getDefault', [SettingsController::class, 'getDefault']);
    Route::get('offers/getActive', [OffersController::class, 'getActive']);
    Route::get('product_categories/for_user', [ProductCategoryController::class, 'getActive']);
    Route::post('product_sub_categories/getbycate', [ProductSubCategoryController::class, 'getFromCateId']);
    Route::post('products/getByCateAndSubCate', [ProductsController::class, 'getByCateAndSubCate']);
    Route::post('products/getProductInfo', [ProductsController::class, 'getById']);
    Route::post('products/getFreelancerProducts', [ProductsController::class, 'getFreelancerProducts']);
    Route::post('freelancer_reviews/getMyReviews', [FreelancerReviewsController::class, 'getMyReviews']);
    Route::post('product_reviews/getMyReviews', [ProductReviewsController::class, 'getMyReviews']);

    Route::post('pages/getContent', [PagesController::class, 'getById']);
    Route::post('otp/verifyOTPReset',[OtpController::class, 'verifyOTPReset'] );

    Route::post('contacts/create',[ContactsController::class, 'save'] );
    Route::post('sendMailToAdmin',[ContactsController::class, 'sendMailToAdmin']);
    Route::get('cities/getHome', [CitiesController::class, 'getActiveCities']);
    Route::get('category/getHome', [CategoryController::class, 'getActiveItem']);

    Route::post('auth/verifyEmail', [AuthController::class, 'verifyEmail']);
    Route::post('auth/verifyPhone', [AuthController::class, 'verifyPhone']);
    Route::post('auth/checkPhoneExist', [AuthController::class, 'checkPhoneExist']);
    Route::get('success_verified',[AuthController::class, 'success_verified']);
    Route::post('otp/verifyOTP',[OtpController::class, 'verifyOTP'] );


    Route::post('sendVerificationOnMail', [AuthController::class, 'sendVerificationOnMail']);
    Route::post('auth/verifyPhoneForFirebaseRegistrations', [AuthController::class, 'verifyPhoneForFirebaseRegistrations']);
    Route::post('verifyPhoneSignup', [AuthController::class, 'verifyPhoneSignup']);

    Route::get('blogs/getTop', [BlogsController::class, 'getTop']);
    Route::get('blogs/getPublic', [BlogsController::class, 'getPublic']);
    Route::post('blogs/getDetails', [BlogsController::class, 'getById']);
});
