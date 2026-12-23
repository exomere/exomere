<?php

use App\Http\Controllers\Admin\ErpBoardController;
use App\Http\Controllers\Admin\ErpCommissionController;
use App\Http\Controllers\Admin\ErpBasicController;
use App\Http\Controllers\Admin\ErpMemberController;
use App\Http\Controllers\Admin\ErpStockController;
use App\Http\Controllers\Admin\ErpOrderController;
use App\Http\Controllers\Admin\ErpPointController;
use App\Http\Controllers\Admin\ErpReviewController;
use App\Http\Controllers\Admin\ErpWithdrawalController;
use App\Http\Controllers\Admin\InquiryController;
use App\Http\Controllers\Admin\MemberController;
use App\Http\Controllers\Admin\NoticeController;
use App\Http\Controllers\Admin\OrganizationController;
use App\Http\Controllers\Admin\CommissionController;
use App\Http\Controllers\FO\AboutController;
use App\Http\Controllers\Admin\AboutPageController;
use App\Services\AboutPages;
use App\Http\Controllers\FO\AjaxController;
use App\Http\Controllers\FO\CommunityController;
use App\Http\Controllers\FO\NewsVideoController;
use App\Http\Controllers\FO\ProductController;
use App\Http\Controllers\LanguageController;
use App\Http\Controllers\MainController;
use App\Http\Controllers\member\JoinController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\dashboard\Analytics;
use App\Http\Controllers\layouts\WithoutMenu;
use App\Http\Controllers\layouts\WithoutNavbar;
use App\Http\Controllers\layouts\Fluid;
use App\Http\Controllers\layouts\Container;
use App\Http\Controllers\layouts\Blank;
use App\Http\Controllers\pages\AccountSettingsAccount;
use App\Http\Controllers\pages\AccountSettingsNotifications;
use App\Http\Controllers\pages\AccountSettingsConnections;
use App\Http\Controllers\pages\MiscError;
use App\Http\Controllers\pages\MiscUnderMaintenance;
use App\Http\Controllers\authentications\LoginBasic;
use App\Http\Controllers\authentications\RegisterBasic;
use App\Http\Controllers\authentications\ForgotPasswordBasic;
use App\Http\Controllers\cards\CardBasic;
use App\Http\Controllers\user_interface\Accordion;
use App\Http\Controllers\user_interface\Alerts;
use App\Http\Controllers\user_interface\Badges;
use App\Http\Controllers\user_interface\Buttons;
use App\Http\Controllers\user_interface\Carousel;
use App\Http\Controllers\user_interface\Collapse;
use App\Http\Controllers\user_interface\Dropdowns;
use App\Http\Controllers\user_interface\Footer;
use App\Http\Controllers\user_interface\ListGroups;
use App\Http\Controllers\user_interface\Modals;
use App\Http\Controllers\user_interface\Navbar;
use App\Http\Controllers\user_interface\Offcanvas;
use App\Http\Controllers\user_interface\PaginationBreadcrumbs;
use App\Http\Controllers\user_interface\Progress;
use App\Http\Controllers\user_interface\Spinners;
use App\Http\Controllers\user_interface\TabsPills;
use App\Http\Controllers\user_interface\Toasts;
use App\Http\Controllers\user_interface\TooltipsPopovers;
use App\Http\Controllers\user_interface\Typography;
use App\Http\Controllers\extended_ui\PerfectScrollbar;
use App\Http\Controllers\extended_ui\TextDivider;
use App\Http\Controllers\icons\Boxicons;
use App\Http\Controllers\form_elements\BasicInput;
use App\Http\Controllers\form_elements\InputGroups;
use App\Http\Controllers\form_layouts\VerticalForm;
use App\Http\Controllers\form_layouts\HorizontalForm;
use App\Http\Controllers\tables\Basic as TablesBasic;

use App\Http\Controllers\CKEditorController;
use App\Http\Controllers\Admin\LoginController;
use App\Http\Controllers\Admin\OrderController;
use App\Http\Controllers\FO\OrderController as orderFoController;
use Illuminate\Support\Facades\Artisan;

if (env('APP_ENV') == 'production' && request()->server('HTTP_HOST') == 'exomere.co.kr') {
    \Illuminate\Support\Facades\URL::forceScheme('https');
}

###################### 미인증 페이지 START ###########################

Artisan::call('storage:link'); //프로덕션에서 심볼릭 오류가 있어서 추가함,,, ㅠㅠ

Route::get('/', [MainController::class, 'index']);

Route::get('/main/{code?}', [MainController::class, 'index']);

Route::prefix('/ajax')->group(function () {
    Route::get('recommend_search_keywords', [AjaxController::class, 'getRecommendSearchKeywords']);
    Route::post('reviews/{review_id}/like', [AjaxController::class, 'setLikeReview']);
});

Route::prefix('/newsandmedia')->group(function () {
    Route::get('/news', [NewsVideoController::class, 'news']);
    Route::get('/videos', [NewsVideoController::class, 'videos']);
});

Route::prefix('/brand')->group(function () {
    Route::get('/', function () {
        return view('pages.brand.brand');
    });
});
Route::prefix('/products')->group(function () {
    Route::get('/', [ProductController::class, 'index'])->name('products.list');
    Route::get('{product}', [ProductController::class, 'productDetail']);
    Route::get('/{product}/reviews', [ProductController::class, 'getProductReviews'])->name('getProductReviews');

    //cart
    Route::post('/cartSave', [ProductController::class, 'cartSave']);
    Route::delete('/cart/delete/{id}', [ProductController::class, 'cartDelete']); //장바구니 단건삭제
    Route::post('/cart/delete-selected', [ProductController::class, 'cartDeleteSelected']);//장바구니 선택삭제

});
Route::get('/about/{page?}', [AboutController::class, 'show'])
    ->whereIn('page', array_keys(AboutPages::PAGES))->name('about.show');

Route::prefix('/community/review')->group(function () {
    Route::get('/', [CommunityController::class, 'reviews'])->name('reviews');
    Route::get('{review}', [CommunityController::class, 'reviewDetail'])->name('reviewDetail');
});

// 언어 변경
Route::get('/set-language/{lang}', [LanguageController::class, 'setLanguage'])->name('setLanguage');

// 회원가입 페이지
Route::get('/signup', [JoinController::class, 'signup'])->name('signup');
Route::get('/check-id', [JoinController::class, 'checkId']);
Route::get('/check-recommend-id', [JoinController::class, 'checkRecommendId']);
// 회원등록
Route::post('/register', [JoinController::class, 'register'])->name('register');
// ck에디터 업로드
Route::post('/ckeditor/upload', [CKEditorController::class, 'upload'])->name('ckeditor.upload');

Route::get('/login', [LoginController::class, 'show'])->middleware('guest')->name('login');

Route::post('/login/perform', [LoginController::class, 'login'])->middleware('guest')->name('login.perform');

###################### 미인증 페이지 END ###########################


###################### 인증 페이지 START###########################
Route::group(['middleware' => 'auth'], function () {
    Route::prefix('/mypage')->group(function () {
        //장바구니
        Route::get('/cart', [ProductController::class, 'myCart']);
        
    });

    //상품리뷰등록
    Route::post('/reviews', [CommunityController::class, 'reviewsStore'])->name('reviewsStore');


    Route::post('/mypage/ordersheet', [orderFoController::class, 'ordersheet'])->name('user.ordersheet');
    Route::post('/mypage/doPayment', [orderFoController::class, 'doPayment']);
    Route::get('/mypage/orderComplete', [orderFoController::class, 'orderComplete'])->name('user.order_complete');
    
    // 메인>커뮤니티 로그인 후 사용가능
    Route::prefix('/community')->group(function () {
        Route::get('notice', [CommunityController::class, 'notice']);
        Route::get('notice/{notice_id}', [CommunityController::class, 'noticeDetail'])->name('community.noticeDetail');
        Route::get('reference', [CommunityController::class, 'reference']);
        Route::get('reference/{reference_id}', [CommunityController::class, 'referenceDetail'])->name(
            'community.referenceDetail'
        );
        Route::get('inquiry', [CommunityController::class, 'inquiry'])->name('fo.inquiry.list');
        Route::post('inquiry/store', [CommunityController::class, 'inquiryStore'])->name('fo.inquiry.store');
    });


    Route::get('logout', [LoginController::class, 'logout'])->name('logout');


    Route::prefix('/management')->group(function () {
        Route::get('/dashboard', [Analytics::class, 'index'])->name('dashboard-analytics');

        /** 내정보 관리 */
        Route::prefix('/member')->group(function () {
            Route::get('/', [MemberController::class, 'info'])->name('member.info');
            Route::post('/member/update-basic', [MemberController::class, 'updateBasicInformation'])->name(
                'member.update.basic'
            );
            Route::post('/member/update-account', [MemberController::class, 'updateAccountInformation'])->name(
                'member.update.account'
            );
            Route::post('/member/update-password', [MemberController::class, 'updatePassword'])->name(
                'member.update.password'
            );
            Route::post('/searchMember', [MemberController::class, 'searchMember'])->name('member.search.member');
            Route::post('/checkMemberID', [ErpMemberController::class, 'checkMemberID']);
        });

        /** 공지사항 */
        Route::prefix('/notice')->group(function () {
            Route::get('/list', [NoticeController::class, 'list'])->name('notice.list');
            Route::get('/detail/{id}', [NoticeController::class, 'detail'])->name('notice.detail');
            Route::get('/create', [NoticeController::class, 'create'])->name('notice.create');
            Route::post('/store', [NoticeController::class, 'store'])->name('notice.store');
            Route::get('/edit/{id}', [NoticeController::class, 'edit'])->name('notice.edit');
            Route::put('/update/{id}', [NoticeController::class, 'update'])->name('notice.update');
            Route::delete('/delete/{id}', [NoticeController::class, 'destroy'])->name('notice.delete');
        });

        /** 1:1문의 */
        Route::prefix('/inquiry')->group(function () {
            Route::get('/list', [InquiryController::class, 'list'])->name('inquiry.list');
            Route::get('/detail/{id}', [InquiryController::class, 'detail'])->name('inquiry.detail');
            Route::get('/create', [InquiryController::class, 'create'])->name('inquiry.create');
            Route::post('/store', [InquiryController::class, 'store'])->name('inquiry.store');
            Route::get('/edit/{id}', [InquiryController::class, 'edit'])->name('inquiry.edit');
            Route::put('/update/{id}', [InquiryController::class, 'update'])->name('inquiry.update');
            Route::delete('/delete/{id}', [InquiryController::class, 'destroy'])->name('inquiry.delete');

            // 1:1 문의 답변
            Route::post('/{id}/comment', [InquiryController::class, 'storeComment'])->name('inquiry.comment.store');
        });
        
        /** 주문 - 주문내역 */
        Route::prefix('/order')->group(function () {
            Route::get('/list', [OrderController::class, 'orderList'])->name('order-list');
            Route::get('/detail/{seq?}', [OrderController::class, 'orderDetail'])->name('order-detail');
            Route::get('/recruitment_list', [OrderController::class, 'recruitmentList'])->name('recruitment-list');
        });

        /** 수당관리 */
        Route::prefix('/commission')->group(function () {
            Route::get('/termClosing', [CommissionController::class, 'termClosing'])->name('term-closing');
            Route::get('/monthlyClosing', [CommissionController::class, 'monthlyClosing'])->name('monthly-closing');
        });

        /** 조직도 */
        Route::prefix('/organization')->group(function () {
            Route::get('/list', [OrganizationController::class, 'list'])->name('organization.list');
            Route::get('/data', [OrganizationController::class, 'getOrgData'])->name('organization.data');
        });

        Route::prefix('/erp')->group(function () {
            Route::middleware('can:manage-about')->prefix('about')->group(function () {
                Route::get('/{page?}/{locale?}', [AboutPageController::class, 'edit'])
                    ->whereIn('page', array_keys(AboutPages::PAGES))->whereIn('locale', array_keys(AboutPages::LANGUAGES))
                    ->name('erp.about.edit');
                Route::post('/{page}/{locale}', [AboutPageController::class, 'save'])
                    ->whereIn('page', array_keys(AboutPages::PAGES))->whereIn('locale', array_keys(AboutPages::LANGUAGES))
                    ->name('erp.about.save');
            });


            // 회원관리 member
            Route::prefix('/member')->group(function () {
                // ㄴ 회원목록/등록
                Route::get('/list', [ErpMemberController::class, 'list'])->name('erp-member.list');
                Route::get('/register/{seq?}', [ErpMemberController::class, 'create'])->name('erp-member.create');
                Route::post('/save', [ErpMemberController::class, 'save'])->name('erp-member.save');
        
                
                Route::post('/del', [ErpMemberController::class, 'del'])->name('erp-member.del');
                Route::get('/export', [ErpMemberController::class, 'exportMemberExcel'])->name('erp-member.export');
                // ㄴ 회원수정내역
                Route::post('/modifyList', [ErpMemberController::class, 'getModifyList'])->name('erp-member.getModifyList');

                // ㄴ 조직도
                Route::prefix('/organization')->group(function () {
                    Route::get('/list', [ErpMemberController::class, 'organizationList'])->name(
                        'erp-member.organization.list'
                    );
                    Route::get('/data', [ErpMemberController::class, 'getOrganizationData'])->name(
                        'erp-member.organization.data'
                    );
                });
            });

            // 주문관리 order
            /** 주문관리 */
            Route::prefix('/order')->group(function () {
                // ㄴ 주문목록/등록
                Route::get('/list', [ErpOrderController::class, 'list'])->name('erp-order-layouts-order-list');
                Route::get('/register/{seq?}', [ErpOrderController::class, 'orderRegister'])->name(
                    'erp-order-layouts-order-register'
                );
                Route::post('/save', [ErpOrderController::class, 'orderSave'])->name('erp-order.save');
                Route::post('/approving', [ErpOrderController::class, 'approving'])->name('erp-order.approving');
                Route::get('/del/{seq?}', [ErpOrderController::class, 'orderDel'])->name('erp-order.del');

                Route::get('/print/{orderId}', [ErpOrderController::class, 'print'])->name('erp-order.print');

                Route::get('/export', [ErpOrderController::class, 'exportExcel'])->name('erp-order.export');
                Route::get('/printDetail', [ErpOrderController::class, 'printDetail'])->name('erp-order.print.detail');
                

                // ㄴ 라인별 주문목록
                Route::get('/line/list', [ErpOrderController::class, 'lineList'])->name('erp-order.line.list');
                /*Route::get('/list', [OrderController::class, 'orderList'])->name('erp-order-layouts-order-list');
                Route::get('/register/{seq?}', [OrderController::class, 'orderRegister'])->name('erp-order-layouts-order-register');
                Route::post('/save', [OrderController::class, 'orderSave'])->name('order.save');
                Route::get('/del/{seq?}', [OrderController::class, 'orderDel'])->name('order.del');*/
            });

            // 수당관리 allowance
             Route::prefix('/commission')->group(function () {
                // ㄴ 기마감
                Route::get('/termClosing', [ErpCommissionController::class, 'termClosing'])->name('erp-allowance.term-closing');
                // ㄴ 기마감 계산
                Route::post('/termCalculation', [ErpCommissionController::class, 'termCalculation'])->name('erp.term.calculation');
                    // ㄴ 기마감 디테일
                    Route::get('/termClosingDetail', [ErpCommissionController::class, 'termClosingDetail'])->name('erp-allowance.term-detail');
                    // ㄴ 개인 기마감 내역
                    Route::get('/termClosingUserDetail', [ErpCommissionController::class, 'termClosingUserDetail'])->name('erp-allowance.term-user');
                // ㄴ 월마감
                Route::get('/monthlyClosing', [ErpCommissionController::class, 'monthlyClosing'])->name('erp-allowance.monthly-closing');
                    // ㄴ 월마감 디테일
                    Route::get('/monthlyClosingDetail', [ErpCommissionController::class, 'monthlyClosingDetail'])->name('erp-allowance.monthly-detail');
                    // ㄴ 개인 월마감 내역
                    Route::get('/monthlyClosingUserDetail', [ErpCommissionController::class, 'monthlyClosingUserDetail'])->name('erp-allowance.monthly-user');

                // ㄴ 월마감 계산
                Route::post('/monthlyCalculation', [ErpCommissionController::class, 'monthlyCalculation'])->name('erp.monthly.calculation');

                // ㄴ 유저별 수수료 상세 내역
                Route::post('/userCommissionList', [ErpCommissionController::class, 'userCommissionList'])->name('erp.user.commission');
                // ㄴ 마감 삭제
                Route::get('/statementDel/{seq?}', [ErpCommissionController::class, 'statementDel'])->name('erp.statement.del');
                Route::get('/confirmation', [ErpCommissionController::class, 'confirmation'])->name('erp-allowance.confirmation');
                Route::get('/export', [ErpCommissionController::class, 'exportCalculationExcel'])->name('erp-allowance.export');
            });

            // 포인트관리 point
            // ㄴ 보너스 포인트
            Route::prefix('/point')->group(function () {
                Route::get('/list', [ErpPointController::class, 'list'])->name('erp-point.list');
                Route::post('/provision', [ErpPointController::class, 'provision'])->name('erp-point.provision');
                Route::post('/getPointList', [ErpPointController::class, 'getPointList'])->name('erp-point.point_list');
                
            });

            // 출금관리 withdrawal
            // ㄴ 보너스 포인트
            Route::prefix('/withdrawal')->group(function () {
                Route::get('/list', [ErpWithdrawalController::class, 'list'])->name('erp-withdrawal.list');
            });

            // 게시판관리 board
            // ㄴ 공지사항
            // ㄴ 1:1문의
            Route::prefix('/board')->group(function () {

                Route::prefix('/notice')->group(function () {
                    Route::get('/list', [ErpBoardController::class, 'noticeList'])->name('erp-board.notice.list');
                    Route::get('/detail/{id}', [ErpBoardController::class, 'noticeDetail'])->name(
                        'erp-board.notice.detail'
                    );
                    Route::get('/create', [ErpBoardController::class, 'noticeCreate'])->name('erp-board.notice.create');
                    Route::post('/store', [ErpBoardController::class, 'noticeStore'])->name('erp-board.notice.store');
                    Route::get('/edit/{id}', [ErpBoardController::class, 'noticeEdit'])->name('erp-board.notice.edit');
                    Route::put('/update/{id}', [ErpBoardController::class, 'noticeUpdate'])->name(
                        'erp-board.notice.update'
                    );
                    Route::delete('/delete/{id}', [ErpBoardController::class, 'noticeDestroy'])->name(
                        'erp-board.notice.delete'
                    );
                });

                Route::prefix('/review')->group(function () {
                    Route::get('/list', [ErpReviewController::class, 'list'])->name('erp-board.review.list');
                    Route::get('/detail/{id}', [ErpReviewController::class, 'detail'])->name('erp-board.review.detail');

                    // 리뷰 답변
                    Route::post('/{id}/comment', [ErpReviewController::class, 'comment'])->name(
                        'erp-board.review.comment.store'
                    );
                });

                Route::prefix('/news')->group(function () {
                    Route::get('/list', [ErpBoardController::class, 'newsList'])->name('erp-board.news.list');
                    Route::get('/detail/{id}', [ErpBoardController::class, 'newsDetail'])->name(
                        'erp-board.news.detail'
                    );
                    Route::get('/create', [ErpBoardController::class, 'newsCreate'])->name('erp-board.news.create');
                    Route::post('/store', [ErpBoardController::class, 'newsStore'])->name('erp-board.news.store');
                    Route::get('/edit/{id}', [ErpBoardController::class, 'newsEdit'])->name('news.edit');
                    Route::put('/update/{id}', [ErpBoardController::class, 'newsUpdate'])->name(
                        'erp-board.news.update'
                    );
                    Route::delete('/delete/{id}', [ErpBoardController::class, 'newsDestroy'])->name(
                        'erp-board.news.delete'
                    );
                });

                Route::prefix('/video')->group(function () {
                    Route::get('/list', [ErpBoardController::class, 'videoList'])->name('erp-board.video.list');
                    Route::get('/detail/{id}', [ErpBoardController::class, 'videoDetail'])->name(
                        'erp-board.video.detail'
                    );
                    Route::get('/create', [ErpBoardController::class, 'videoCreate'])->name('erp-board.video.create');
                    Route::post('/store', [ErpBoardController::class, 'videoStore'])->name('erp-board.video.store');
                    Route::get('/edit/{id}', [ErpBoardController::class, 'videoEdit'])->name('video.edit');
                    Route::put('/update/{id}', [ErpBoardController::class, 'videoUpdate'])->name(
                        'erp-board.video.update'
                    );
                    Route::delete('/delete/{id}', [ErpBoardController::class, 'videoDestroy'])->name(
                        'erp-board.video.delete'
                    );
                });

                Route::prefix('/reference')->group(function () {
                    Route::get('/list', [ErpBoardController::class, 'referenceList'])->name('erp-board.reference.list');
                    Route::get('/detail/{id}', [ErpBoardController::class, 'referenceDetail'])->name(
                        'erp-board.reference.detail'
                    );
                    Route::get('/create', [ErpBoardController::class, 'referenceCreate'])->name('erp-board.reference.create');
                    Route::post('/store', [ErpBoardController::class, 'referenceStore'])->name('erp-board.reference.store');
                    Route::get('/edit/{id}', [ErpBoardController::class, 'referenceEdit'])->name('reference.edit');
                    Route::put('/update/{id}', [ErpBoardController::class, 'referenceUpdate'])->name(
                        'erp-board.reference.update'
                    );
                    Route::delete('/delete/{id}', [ErpBoardController::class, 'referenceDestroy'])->name(
                        'erp-board.reference.delete'
                    );
                });

                Route::prefix('/banner')->group(function () {
                    Route::get('/list', [ErpBoardController::class, 'bannerList'])->name('erp-board.banner.list');
                    Route::get('/detail/{id}', [ErpBoardController::class, 'bannerDetail'])->name(
                        'erp-board.banner.detail'
                    );
                    Route::get('/create', [ErpBoardController::class, 'bannerCreate'])->name('erp-board.banner.create');
                    Route::post('/store', [ErpBoardController::class, 'bannerStore'])->name('erp-board.banner.store');
                    Route::get('/edit/{id}', [ErpBoardController::class, 'bannerEdit'])->name('banner.edit');
                    Route::put('/update/{id}', [ErpBoardController::class, 'bannerUpdate'])->name(
                        'erp-board.banner.update'
                    );
                    Route::delete('/delete/{id}', [ErpBoardController::class, 'bannerDestroy'])->name(
                        'erp-board.banner.delete'
                    );
                });

                /** 1:1문의 */
                Route::prefix('/inquiry')->group(function () {
                    Route::get('/list', [ErpBoardController::class, 'inquiryList'])->name('erp-board.inquiry.list');
                    Route::get('/detail/{id}', [ErpBoardController::class, 'inquiryDetail'])->name(
                        'erp-board.inquiry.detail'
                    );
                    Route::get('/create', [ErpBoardController::class, 'inquiryCreate'])->name(
                        'erp-board.inquiry.create'
                    );
                    Route::post('/store', [ErpBoardController::class, 'inquiryStore'])->name('erp-board.inquiry.store');
                    Route::get('/edit/{id}', [ErpBoardController::class, 'inquiryEdit'])->name(
                        'erp-board.inquiry.edit'
                    );
                    Route::put('/update/{id}', [ErpBoardController::class, 'inquiryUpdate'])->name(
                        'erp-board.inquiry.update'
                    );
                    Route::delete('/delete/{id}', [ErpBoardController::class, 'inquiryDestroy'])->name(
                        'erp-board.inquiry.delete'
                    );
                    // 1:1 문의 답변
                    Route::post('/{id}/comment', [ErpBoardController::class, 'inquiryStoreComment'])->name(
                        'erp-board.inquiry.comment.store'
                    );
                });
            });

            // 기초정보 basic info
            // ㄴ 관리자목록/등록
            // ㄴ 센터목록/등록
            // ㄴ 상품목록/등록
            // ㄴ 분양몰목록/등록
            Route::prefix('/basic')->group(function () {
                Route::prefix('/manager')->group(function () {
                    Route::get('/list', [ErpBasicController::class, 'managerList'])->name('basic-layouts-member-list');
                    Route::get('/register/{seq?}', [ErpBasicController::class, 'memberRegister'])->name(
                        'basic-layouts-member-register'
                    );
                    Route::post('/save', [ErpBasicController::class, 'memberSave'])->name('member.save');
                    Route::get('/del/{seq?}', [ErpBasicController::class, 'memberDel'])->name('member.del');
                });

                /** 센터관리 */
                Route::prefix('/center')->group(function () {
                    Route::get('/list', [ErpBasicController::class, 'centerList'])->name('basic-layouts-center-list');
                    Route::get('/register/{seq?}', [ErpBasicController::class, 'centerRegister'])->name(
                        'basic-layouts-center-register'
                    );
                    Route::post('/save', [ErpBasicController::class, 'centerSave'])->name('center.save');
                    Route::get('/del/{seq?}', [ErpBasicController::class, 'centerDel'])->name('center.del');
                });

                /** 상품관리 */
                Route::prefix('/item')->group(function () {
                    Route::get('/list', [ErpBasicController::class, 'itemList'])->name('basic-layouts-item-list');
                    Route::get('/register/{seq?}', [ErpBasicController::class, 'itemRegister'])->name(
                        'basic-layouts-item-register'
                    );
                    Route::post('/save', [ErpBasicController::class, 'itemSave'])->name('item.save');
                    Route::get('/del/{seq?}', [ErpBasicController::class, 'itemDel'])->name('item.del');
                });

                /** 재고 */
                Route::prefix('/stock')->group(function () {
                    Route::get('/list', [ErpStockController::class, 'stockList'])->name('basic-layouts-stock-list');
                    Route::get('/register', [ErpStockController::class, 'register'])->name('stock.register');
                    Route::post('/save', [ErpStockController::class, 'stockSave'])->name('stock.save');
                });

                /** 분양몰관리 */
                Route::prefix('/distribute')->group(function () {
                    Route::get('/list', [ErpBasicController::class, 'distributeList'])->name(
                        'basic-layouts-distribute-list'
                    );
                    Route::get('/register/{seq?}', [ErpBasicController::class, 'distributeRegister'])->name(
                        'basic-layouts-distribute-register'
                    );
                    Route::post('/save', [ErpBasicController::class, 'distributeSave'])->name('distribute.save');
                    Route::get('/del/{seq?}', [ErpBasicController::class, 'distributeDel'])->name('distribute.del');
                });
            });

            // 재고관리 inventory
            // ㄴ 주문출고
            // ㄴ 배송관리
            // ㄴ 입출관리
            // ㄴ 센터 입출관리
            // ㄴ 기타 입출관리
            // ㄴ 회원 출고관리
            // ㄴ 입출 등록 현황
            // ㄴ 재고현황
            // ㄴ 주문별 출고관리
            Route::prefix('/inventory')->group(function () {
                // ErpInventoryController

            });
        });

        // layout
        Route::get('/layouts/without-menu', [WithoutMenu::class, 'index'])->name('layouts-without-menu');
        Route::get('/layouts/without-navbar', [WithoutNavbar::class, 'index'])->name('layouts-without-navbar');
        Route::get('/layouts/fluid', [Fluid::class, 'index'])->name('layouts-fluid');
        Route::get('/layouts/container', [Container::class, 'index'])->name('layouts-container');
        Route::get('/layouts/blank', [Blank::class, 'index'])->name('layouts-blank');

        // pages
        Route::get('/pages/account-settings-account', [AccountSettingsAccount::class, 'index'])->name(
            'pages-account-settings-account'
        );
        Route::get('/pages/account-settings-notifications', [AccountSettingsNotifications::class, 'index'])->name(
            'pages-account-settings-notifications'
        );
        Route::get('/pages/account-settings-connections', [AccountSettingsConnections::class, 'index'])->name(
            'pages-account-settings-connections'
        );
        Route::get('/pages/misc-error', [MiscError::class, 'index'])->name('pages-misc-error');
        Route::get('/pages/misc-under-maintenance', [MiscUnderMaintenance::class, 'index'])->name(
            'pages-misc-under-maintenance'
        );

        // authentication
        Route::get('/auth/login-basic', [LoginBasic::class, 'index'])->name('auth-login-basic');
        Route::get('/auth/register-basic', [RegisterBasic::class, 'index'])->name('auth-register-basic');
        Route::get('/auth/forgot-password-basic', [ForgotPasswordBasic::class, 'index'])->name(
            'auth-reset-password-basic'
        );

        // cards
        Route::get('/cards/basic', [CardBasic::class, 'index'])->name('cards-basic');

        // User Interface
        Route::get('/ui/accordion', [Accordion::class, 'index'])->name('ui-accordion');
        Route::get('/ui/alerts', [Alerts::class, 'index'])->name('ui-alerts');
        Route::get('/ui/badges', [Badges::class, 'index'])->name('ui-badges');
        Route::get('/ui/buttons', [Buttons::class, 'index'])->name('ui-buttons');
        Route::get('/ui/carousel', [Carousel::class, 'index'])->name('ui-carousel');
        Route::get('/ui/collapse', [Collapse::class, 'index'])->name('ui-collapse');
        Route::get('/ui/dropdowns', [Dropdowns::class, 'index'])->name('ui-dropdowns');
        Route::get('/ui/footer', [Footer::class, 'index'])->name('ui-footer');
        Route::get('/ui/list-groups', [ListGroups::class, 'index'])->name('ui-list-groups');
        Route::get('/ui/modals', [Modals::class, 'index'])->name('ui-modals');
        Route::get('/ui/navbar', [Navbar::class, 'index'])->name('ui-navbar');
        Route::get('/ui/offcanvas', [Offcanvas::class, 'index'])->name('ui-offcanvas');
        Route::get('/ui/pagination-breadcrumbs', [PaginationBreadcrumbs::class, 'index'])->name(
            'ui-pagination-breadcrumbs'
        );
        Route::get('/ui/progress', [Progress::class, 'index'])->name('ui-progress');
        Route::get('/ui/spinners', [Spinners::class, 'index'])->name('ui-spinners');
        Route::get('/ui/tabs-pills', [TabsPills::class, 'index'])->name('ui-tabs-pills');
        Route::get('/ui/toasts', [Toasts::class, 'index'])->name('ui-toasts');
        Route::get('/ui/tooltips-popovers', [TooltipsPopovers::class, 'index'])->name('ui-tooltips-popovers');
        Route::get('/ui/typography', [Typography::class, 'index'])->name('ui-typography');

        // extended ui
        Route::get('/extended/ui-perfect-scrollbar', [PerfectScrollbar::class, 'index'])->name(
            'extended-ui-perfect-scrollbar'
        );
        Route::get('/extended/ui-text-divider', [TextDivider::class, 'index'])->name('extended-ui-text-divider');

        // icons
        Route::get('/icons/boxicons', [Boxicons::class, 'index'])->name('icons-boxicons');

        // form elements
        Route::get('/forms/basic-inputs', [BasicInput::class, 'index'])->name('forms-basic-inputs');
        Route::get('/forms/input-groups', [InputGroups::class, 'index'])->name('forms-input-groups');

        // form layouts
        Route::get('/form/layouts-vertical', [VerticalForm::class, 'index'])->name('form-layouts-vertical');
        Route::get('/form/layouts-horizontal', [HorizontalForm::class, 'index'])->name('form-layouts-horizontal');

        // tables
        Route::get('/tables/basic', [TablesBasic::class, 'index'])->name('tables-basic');
    });
});
###################### 인증 페이지 END ###########################
