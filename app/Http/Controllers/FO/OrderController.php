<?php

namespace App\Http\Controllers\FO;

use App\Services\OnPlatPayment;
use App\Http\Controllers\Exomere;


use App\Models\ExCart;
use App\Models\ExCenter;
use App\Models\ExItem;
use App\Models\ExMember;
use App\Models\ExPointLog;

use App\Models\ExOrder;


use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
class OrderController extends Exomere
{

    public function ordersheet(Request $request)
    {
        $ex_member = ExMember::find($request->session()->get("member_seq"));
        // dd($request->input());
        $cnt = 0;
        $item_info = [];
        $total_price = 0;
        $total_pv = 0;
        $locale = app()->getLocale();
        if($request->type == 'cart'){
            
            foreach($request->item as $item => $key){
                
                $ex_item = ExItem::find($item);
        
                if ($locale == "ko") {
                    $price_simbol = "₩";
                    $item_info[$cnt]["pd_name"] = $ex_item->name;
                    if($ex_member->member_position == "회원"){
                        $pd_price = $ex_item->mem_price ?? 0;
                        $pd_pv = $ex_item->mem_pv ?? 0;
                    }else if($ex_member->member_position == "총판"){
                        $pd_price = $ex_item->exclusive_price ?? 0;
                        $pd_pv = $ex_item->exclusive_pv ?? 0;
                    }else if($ex_member->member_position == "총판1"){
                        $pd_price = $ex_item->exclusive_price1 ?? 0;
                        $pd_pv = $ex_item->exclusive_pv1 ?? 0;
                    }else if($ex_member->member_position == "뷰티플래너"){
                        $pd_price = $ex_item->planer_price ?? 0;
                        $pd_pv = $ex_item->planer_pv ?? 0;
                    }else if($ex_member->member_position == "대리점"){
                        $pd_price = $ex_item->store_price ?? 0;
                        $pd_pv = $ex_item->store_pv ?? 0;
                    }else{
                        $pd_price = $ex_item->exclusive_price ?? 0;
                        $pd_pv = $ex_item->exclusive_pv ?? 0;
                    }
                } else {
                    $item_info[$cnt]["pd_name"] = $ex_item->name_en;
                    if ($locale == "jp") {
                        $pd_price = $ex_item->price_y;
                        $pd_pv = $ex_item->pv_y;
                        $price_simbol = "¥";
    
                        if (request()->session()->get('member_position') == "총판") {
                            $pd_price = $ex_item->exclusive_price_y;
                            $pd_pv = $ex_item->exclusive_pv_y;
                        }elseif (request()->session()->get('member_position') == "총판1") {
                            $pd_price = $ex_item->exclusive_price1_y;
                            $pd_pv = $ex_item->exclusive_pv1_y;
                        } elseif (request()->session()->get('member_position') == "회원") {
                            $pd_price = $ex_item->mem_price_y;
                            $pd_pv = $ex_item->mem_pv_y;
                        } elseif (request()->session()->get('member_position') == "뷰티플래너") {
                            $pd_price = $ex_item->planer_price_y;
                            $pd_pv = $ex_item->planer_pv_y;
                        } elseif (request()->session()->get('member_position') == "대리점") {
                            $pd_price = $ex_item->store_price_y;
                            $pd_pv = $ex_item->store_pv_y;
                        } else {
                            $pd_price = $ex_item->exclusive_price_y;
                            $pd_pv = $ex_item->exclusive_pv_y;
                        }
    
                    } else {
                        if ($locale == "cn") {
                            $pd_price = $ex_item->price_c;
                            $pd_pv = $ex_item->pv_c;
                            $price_simbol = "HK$";
    
                            if (request()->session()->get('member_position') == "총판") {
                                $pd_price = $ex_item->exclusive_price_c;
                                $pd_pv = $ex_item->exclusive_pv_c;
                            }elseif (request()->session()->get('member_position') == "총판1") {
                                $pd_price = $ex_item->exclusive_price1_c;
                                $pd_pv = $ex_item->exclusive_pv1_c;
                            } elseif (request()->session()->get('member_position') == "회원") {
                                $pd_price = $ex_item->mem_price_c;
                                $pd_pv = $ex_item->mem_pv_c;
                            } elseif (request()->session()->get('member_position') == "뷰티플래너") {
                                $pd_price = $ex_item->planer_price_c;
                                $pd_pv = $ex_item->planer_pv_c;
                            } elseif (request()->session()->get('member_position') == "대리점") {
                                $pd_price = $ex_item->store_price_c;
                                $pd_pv = $ex_item->store_pv_c;
                            } else {
                                $pd_price = $ex_item->exclusive_price_c;
                                $pd_pv = $ex_item->exclusive_pv_c;
                            }
    
                        } else {
                            $pd_price = $ex_item->price_d;
                            $pd_pv = $ex_item->pv_d;
                            $price_simbol = "$";
    
                            if (request()->session()->get('member_position') == "총판") {
                                $pd_price = $ex_item->exclusive_price_d;
                                $pd_pv = $ex_item->exclusive_pv_d;
                            }elseif (request()->session()->get('member_position') == "총판1") {
                                $pd_price = $ex_item->exclusive_price1_d;
                                $pd_pv = $ex_item->exclusive_pv1_d;
                            } elseif (request()->session()->get('member_position') == "회원") {
                                $pd_price = $ex_item->mem_price_d;
                                $pd_pv = $ex_item->mem_pv_d;
                            } elseif (request()->session()->get('member_position') == "뷰티플래너") {
                                $pd_price = $ex_item->planer_price_d;
                                $pd_pv = $ex_item->planer_pv_d;
                            } elseif (request()->session()->get('member_position') == "대리점") {
                                $pd_price = $ex_item->store_price_d;
                                $pd_pv = $ex_item->store_pv_d;
                            } else {
                                $pd_price = $ex_item->exclusive_price_d;
                                $pd_pv = $ex_item->exclusive_pv_d;
                            }
                        }
                    }
                }
        
               
                $item_info[$cnt]["pd_qty"] = $request->quantity[$item][0];
                $item_info[$cnt]["pd_id"] = $ex_item->id;
                $item_info[$cnt]["pd_img"] = Storage::url('public/data/'.$ex_item->thum_img);
                $item_info[$cnt]["pd_price"] = $pd_price;
                $item_info[$cnt]["pd_pv"] = $pd_pv;
                
                $total_price += $item_info[$cnt]["pd_qty"] * $item_info[$cnt]["pd_price"];
                $total_pv += $item_info[$cnt]["pd_qty"] * $item_info[$cnt]["pd_pv"];

                $cnt++;
            }
        }else{
            $ex_item = ExItem::find($request->pd_id);

            if ($locale == "ko") {
                    $price_simbol = "₩";
                    $item_info[0]["pd_name"] = $ex_item->name;
                    if($ex_member->member_position == "회원"){
                        $pd_price = $ex_item->mem_price ?? 0;
                        $pd_pv = $ex_item->mem_pv ?? 0;
                    }else if($ex_member->member_position == "총판"){
                        $pd_price = $ex_item->exclusive_price ?? 0;
                        $pd_pv = $ex_item->exclusive_pv ?? 0;
                    }else if($ex_member->member_position == "총판1"){
                        $pd_price = $ex_item->exclusive_price1 ?? 0;
                        $pd_pv = $ex_item->exclusive_pv1 ?? 0;
                    }else if($ex_member->member_position == "뷰티플래너"){
                        $pd_price = $ex_item->planer_price ?? 0;
                        $pd_pv = $ex_item->planer_pv ?? 0;
                    }else if($ex_member->member_position == "대리점"){
                        $pd_price = $ex_item->store_price ?? 0;
                        $pd_pv = $ex_item->store_pv ?? 0;
                    }else{
                        $pd_price = $ex_item->exclusive_price ?? 0;
                        $pd_pv = $ex_item->exclusive_pv ?? 0;
                    }
                } else {
                    $item_info[0]["pd_name"] = $ex_item->name_en;
                    if ($locale == "jp") {
                        $pd_price = $ex_item->price_y;
                        $pd_pv = $ex_item->pv_y;
                        $price_simbol = "¥";
    
                        if (request()->session()->get('member_position') == "총판") {
                            $pd_price = $ex_item->exclusive_price_y;
                            $pd_pv = $ex_item->exclusive_pv_y;
                        }elseif (request()->session()->get('member_position') == "총판1") {
                            $pd_price = $ex_item->exclusive_price1_y;
                            $pd_pv = $ex_item->exclusive_pv1_y;
                        } elseif (request()->session()->get('member_position') == "회원") {
                            $pd_price = $ex_item->mem_price_y;
                            $pd_pv = $ex_item->mem_pv_y;
                        } elseif (request()->session()->get('member_position') == "뷰티플래너") {
                            $pd_price = $ex_item->planer_price_y;
                            $pd_pv = $ex_item->planer_pv_y;
                        } elseif (request()->session()->get('member_position') == "대리점") {
                            $pd_price = $ex_item->store_price_y;
                            $pd_pv = $ex_item->store_pv_y;
                        } else {
                            $pd_price = $ex_item->exclusive_price_y;
                            $pd_pv = $ex_item->exclusive_pv_y;
                        }
    
                    } else {
                        if ($locale == "cn") {
                            $pd_price = $ex_item->price_c;
                            $pd_pv = $ex_item->pv_c;
                            $price_simbol = "HK$";
    
                            if (request()->session()->get('member_position') == "총판") {
                                $pd_price = $ex_item->exclusive_price_c;
                                $pd_pv = $ex_item->exclusive_pv_c;
                            }elseif (request()->session()->get('member_position') == "총판1") {
                                $pd_price = $ex_item->exclusive_price1_c;
                                $pd_pv = $ex_item->exclusive_pv1_c;
                            } elseif (request()->session()->get('member_position') == "회원") {
                                $pd_price = $ex_item->mem_price_c;
                                $pd_pv = $ex_item->mem_pv_c;
                            } elseif (request()->session()->get('member_position') == "뷰티플래너") {
                                $pd_price = $ex_item->planer_price_c;
                                $pd_pv = $ex_item->planer_pv_c;
                            } elseif (request()->session()->get('member_position') == "대리점") {
                                $pd_price = $ex_item->store_price_c;
                                $pd_pv = $ex_item->store_pv_c;
                            } else {
                                $pd_price = $ex_item->exclusive_price_c;
                                $pd_pv = $ex_item->exclusive_pv_c;
                            }
    
                        } else {
                            $pd_price = $ex_item->price_d;
                            $pd_pv = $ex_item->pv_d;
                            $price_simbol = "$";
    
                            if (request()->session()->get('member_position') == "총판") {
                                $pd_price = $ex_item->exclusive_price_d;
                                $pd_pv = $ex_item->exclusive_pv_d;
                            }elseif (request()->session()->get('member_position') == "총판1") {
                                $pd_price = $ex_item->exclusive_price1_d;
                                $pd_pv = $ex_item->exclusive_pv1_d;
                            } elseif (request()->session()->get('member_position') == "회원") {
                                $pd_price = $ex_item->mem_price_d;
                                $pd_pv = $ex_item->mem_pv_d;
                            } elseif (request()->session()->get('member_position') == "뷰티플래너") {
                                $pd_price = $ex_item->planer_price_d;
                                $pd_pv = $ex_item->planer_pv_d;
                            } elseif (request()->session()->get('member_position') == "대리점") {
                                $pd_price = $ex_item->store_price_d;
                                $pd_pv = $ex_item->store_pv_d;
                            } else {
                                $pd_price = $ex_item->exclusive_price_d;
                                $pd_pv = $ex_item->exclusive_pv_d;
                            }
                        }
                    }
                }
    
        
            $item_info[0]["pd_qty"] = $request->pd_qty;
            $item_info[0]["pd_id"] = $request->pd_id;
            $item_info[0]["pd_img"] = Storage::url('public/data/'.$ex_item->thum_img);
            $item_info[0]["pd_price"] = $pd_price;
            $item_info[0]["pd_pv"] = $pd_pv;

            $total_price += $item_info[0]["pd_qty"] * $item_info[0]["pd_price"];
            $total_pv += $item_info[0]["pd_qty"] * $item_info[0]["pd_pv"];
        }
       
        $datas = [
            "ex_member" => $ex_member,
            "items" => $item_info,
            "card_compnay" => self::_PAYMENT_CARD_COMPANY,
            "total_price" => $total_price,
            "delivery_price" => ($total_price >= 300000) ? 0 : 4000,
            "total_pv" => $total_pv,
            "price_simbol" => $price_simbol,
        ];

        return view('pages.mypage.ordersheet')->with($datas);
    }

    public function doPayment(Request $request){
        
        $ex_member = ExMember::find($request->session()->get("member_seq"));
        
        $item_array = [];
        $account_info = [];
        $point_payment = $request->use_point ?? 0;
        $card_payment = 0;
        $account_payment = 0;

        // $phone = str_replace('-','',$request->user_phone);
        $phone =  preg_replace("/\s+/", "", str_replace('-','',$ex_member->phone));
    
        $total_pv = 0;
        $total_amount = 0;
        

        for ($i = 0; $i < count($request->pd_id); $i++) {

            $item_info = ExItem::find($request->pd_id[$i]);

            if ($request->payment_type === 'card' && !filter_var($request->pd_qty[$i] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]])) {
                return view('pages.mypage.order_fail', ['msg' => '상품 수량을 확인해 주세요.']);
            }

            $item_array[$i]['pd_seq'] = $item_info->id;
            $item_array[$i]['pd_qty'] = $request->pd_qty[$i];

            $locale = app()->getLocale();

            if ($locale == "ko") {
                $price_simbol = "₩";

                if($ex_member->member_position == "회원"){
                    $pd_price = $item_info->mem_price ?? 0;
                    $pd_pv = $item_info->mem_pv ?? 0;
                }else if($ex_member->member_position == "총판"){
                    $pd_price = $item_info->exclusive_price ?? 0;
                    $pd_pv = $item_info->exclusive_pv ?? 0;
                }else if($ex_member->member_position == "총판1"){
                    $pd_price = $item_info->exclusive_price1 ?? 0;
                    $pd_pv = $item_info->exclusive_pv1 ?? 0;
                }else if($ex_member->member_position == "뷰티플래너"){
                    $pd_price = $item_info->planer_price ?? 0;
                    $pd_pv = $item_info->planer_pv ?? 0;
                }else if($ex_member->member_position == "대리점"){
                    $pd_price = $item_info->store_price ?? 0;
                    $pd_pv = $item_info->store_pv ?? 0;
                }else{
                    $pd_price = $item_info->exclusive_price ?? 0;
                    $pd_pv = $item_info->exclusive_pv ?? 0;
                }
            } else {

                if ($locale == "jp") {
                    $pd_price = $item_info->price_y;
                    $pd_pv = $item_info->pv_y;
                    $price_simbol = "¥";

                    if (request()->session()->get('member_position') == "총판") {
                        $pd_price = $item_info->exclusive_price_y;
                        $pd_pv = $item_info->exclusive_pv_y;
                    }elseif (request()->session()->get('member_position') == "총판1") {
                        $pd_price = $item_info->exclusive_price1_y;
                        $pd_pv = $item_info->exclusive_pv1_y;
                    } elseif (request()->session()->get('member_position') == "회원") {
                        $pd_price = $item_info->mem_price_y;
                        $pd_pv = $item_info->mem_pv_y;
                    } elseif (request()->session()->get('member_position') == "뷰티플래너") {
                        $pd_price = $item_info->planer_price_y;
                        $pd_pv = $item_info->planer_pv_y;
                    } elseif (request()->session()->get('member_position') == "대리점") {
                        $pd_price = $item_info->store_price_y;
                        $pd_pv = $item_info->store_pv_y;
                    } else {
                        $pd_price = $item_info->exclusive_price_y;
                        $pd_pv = $item_info->exclusive_pv_y;
                    }

                } else {
                    if ($locale == "cn") {
                        $pd_price = $item_info->price_c;
                        $pd_pv = $item_info->pv_c;
                        $price_simbol = "HK$";

                        if (request()->session()->get('member_position') == "총판") {
                            $pd_price = $item_info->exclusive_price_c;
                            $pd_pv = $item_info->exclusive_pv_c;
                        }elseif (request()->session()->get('member_position') == "총판1") {
                            $pd_price = $item_info->exclusive_price1_c;
                            $pd_pv = $item_info->exclusive_pv1_c;
                        } elseif (request()->session()->get('member_position') == "회원") {
                            $pd_price = $item_info->mem_price_c;
                            $pd_pv = $item_info->mem_pv_c;
                        } elseif (request()->session()->get('member_position') == "뷰티플래너") {
                            $pd_price = $item_info->planer_price_c;
                            $pd_pv = $item_info->planer_pv_c;
                        } elseif (request()->session()->get('member_position') == "대리점") {
                            $pd_price = $item_info->store_price_c;
                            $pd_pv = $item_info->store_pv_c;
                        } else {
                            $pd_price = $item_info->exclusive_price_c;
                            $pd_pv = $item_info->exclusive_pv_c;
                        }

                    } else {
                        $pd_price = $item_info->price_d;
                        $pd_pv = $item_info->pv_d;
                        $price_simbol = "$";

                        if (request()->session()->get('member_position') == "총판") {
                            $pd_price = $item_info->exclusive_price_d;
                            $pd_pv = $item_info->exclusive_pv_d;
                        }elseif (request()->session()->get('member_position') == "총판1") {
                            $pd_price = $item_info->exclusive_price1_d;
                            $pd_pv = $item_info->exclusive_pv1_d;
                        } elseif (request()->session()->get('member_position') == "회원") {
                            $pd_price = $item_info->mem_price_d;
                            $pd_pv = $item_info->mem_pv_d;
                        } elseif (request()->session()->get('member_position') == "뷰티플래너") {
                            $pd_price = $item_info->planer_price_d;
                            $pd_pv = $item_info->planer_pv_d;
                        } elseif (request()->session()->get('member_position') == "대리점") {
                            $pd_price = $item_info->store_price_d;
                            $pd_pv = $item_info->store_pv_d;
                        } else {
                            $pd_price = $item_info->exclusive_price_d;
                            $pd_pv = $item_info->exclusive_pv_d;
                        }
                    }
                }
            }

            $item_array[$i]['pd_price'] = $pd_price;
            $item_array[$i]['pd_name'] = $item_info->name;
            $item_array[$i]['pd_pv'] = $pd_pv;
            $total_amount +=  (1*($pd_price) * (1*$request->pd_qty[$i]));
            $total_pv += (1*($pd_pv) * (1*$request->pd_qty[$i]));
        }

        if(isset($request->account_number)){
            for ($i = 0; $i < count($request->account_number); $i++) {
                $account_info[0]['account_number'] = "KB국민 계좌번호 989801-00-072129 ㈜엑소미어";
                $account_info[0]['account_head'] = $request->account_name;
                $account_info[0]['account_date'] = $request->account_date;
                $account_info[0]['account_payment_price'] = $request->total_price;
            }
        }
        $card_info_in_array = [];
        if($request->payment_type == 'card'){
            $shipping = $request->receipt_method === 'scene' || $total_amount >= 300000 ? 0 : 4000;
            if (!ctype_digit((string) $point_payment) || $point_payment > ($ex_member->remain_points ?? 0)
                || (string) $request->total_price !== (string) ($total_amount + $shipping - $point_payment)) {
                return view('pages.mypage.order_fail', ['msg' => '주문 금액과 사용 포인트를 확인해 주세요.']);
            }

            $payment = app(OnPlatPayment::class);
            $card = $payment->authorize($request->payment_token ?? '', 0, $ex_member->id, [
                'product' => $item_array[0]['pd_name'].' 외 '.(count($item_array) - 1),
                'name' => $request->card_name ?? '',
                'phone' => $phone,
                'amount' => $request->total_price,
                'number' => $request->card_number ?? '',
                'installment' => $request->card_installment ?? '0',
                'expiry' => $request->card_year.str_pad($request->card_month ?? '', 2, '0', STR_PAD_LEFT),
                'pin' => $request->card_password ?? '',
                'dob' => $request->user_brith ?? '',
                'company' => $request->card_company ?? '',
            ]);
            if (isset($card['error'])) {
                return view('pages.mypage.order_fail', ['msg' => $card['error']]);
            }

            $is_approval = 'Y';
            $card_info_in_array[] = $card;
            $card_payment = $card['card_payment_price'];
            $return_card_info = ['approval_num' => $card['card_approval_number']];
        }else{
            $account_info[0]['account_number'] = "KB국민 계좌번호 989801-00-072129 ㈜엑소미어";
            $account_info[0]['account_head'] = $request->account_name;
            $account_info[0]['account_date'] = date("Y-m-d");
            $account_info[0]['account_payment_price'] = $request->total_price;
            $account_payment = $request->total_price;
        }
        
        $ex_center = ExCenter::find( $ex_member->local_store );

        $order_code = "ex-".date("YmdHis").rand(100,999);

        $info_total_price = $request->total_price ?? 0;
        
        $delivery_fee = 4000;
        if($request->receipt_method == 'scene'){
            $delivery_fee = 0;
        }
        if($request->total_price > 300000){
            $delivery_fee = 0;
        }

        if($request->total_price < 300000){
            $info_total_price = $request->total_price - $delivery_fee + $point_payment;
        }else{
            $info_total_price = $request->total_price + $point_payment ?? 0;
        }

        if (isset($shipping)) {
            $delivery_fee = $shipping;
            $info_total_price = $total_amount;
        }

        $order_type = 'new';
        if(request()->session()->get('member_position') == "총판"){
            $order_type = 'repurchase';
        }else if(request()->session()->get('member_position') == "총판1"){
            $order_type = 'repurchase';
        }else if(request()->session()->get('member_position') == "우수총판"){
            $order_type = 'repurchase';
        }else if(request()->session()->get('member_position') == "최우수총판"){
            $order_type = 'repurchase';
        }

        $input_data = [
            "order_code" => $order_code,
            "member_seq" => $ex_member->id ?? null,
            "member_id" => $ex_member->member_id ,
            "member_name" => $ex_member->name, 
            "recommend_seq" => $ex_member->recommend_seq ?? null,
            "recommend_id" => $ex_member->recommend_id ?? null,
            "recommend_name" => $ex_member->recommend_name ?? null,
            "order_type" => $order_type,
            "center_seq" => $ex_center->id ?? null,
            "center_name" => $ex_center->name ?? null,
            "receipt_method" => $request->receipt_method ?? 'scene',
            "delivery_name" => $request->user_name ?? '-',
            "delivery_phone" => $request->user_phone ?? '-',
            "zipcode" => $request->zipcode ?? '-',
            "address" => $request->address ?? '-',
            "address_detail" => $request->address_detail ?? '-',
            "remark" => $request->address_remark ?? '',
            "total_amount" => $info_total_price ?? 0,
            "total_pv" => $total_pv ?? 0,
            "remaining_amount" => 0,
            "payment_amount" => ($request->total_price  ?? 0) + $point_payment,
            "delivery_amount" => $delivery_fee ?? 0,
            "point_payment" => $point_payment ?? 0,
            "card_payment" => $card_payment ?? 0,
            "account_payment" => $account_payment ?? 0,
            "is_approval" => $is_approval ?? 'N',
            "item_info" => json_encode($item_array) ?? [],
            "card_info" => json_encode($card_info_in_array) ?? [],
            "account_info" => json_encode($account_info) ?? [],
            "order_date" => date("Y-m-d H:i:s"),
            "site_code" => $ex_member->site_code ?? 'exomere',
            "reg_name" => "F/O 본인결제",
        ];
        // dd($input_data);
        $create_order = ExOrder::create($input_data);
        if (isset($payment)) {
            $payment->attach([$card['track_id']], $create_order->id);
        }
        ExCart::where('member_seq', $ex_member->id)->whereIn('pd_seq', $request->pd_id)->delete();

        if($point_payment > 0){
            
            $remain_points = ($ex_member->remain_points - $point_payment);
            $payment_points = $ex_member->payment_points;
            
            
            $ex_member->update([
                "remain_points" => $remain_points,
                "payment_points" => $payment_points,
            ]);
    
            ExPointLog::create([
                "kind" => "extinction",
                "date" => date("Y-m-d H:i:s"),
                "member_seq" => $ex_member->id,
                "point" => $point_payment,
                "remark" => $create_order->id."번에 주문에 사용 F/O",
            ]);
        }

        $complete_data = [
            "input_data" => $input_data,
            "payment_type" => $request->payment_type,
            "return_card_info" => $return_card_info ?? [],
            "total_amount" => $request->total_price,
            "point_payment" => $point_payment,
            "phone" => $request->user_phone,
        ];
        return redirect()->route('user.order_complete')->with('completed_order', $complete_data);
    }

    public function orderComplete(Request $request)
    {
        $order = $request->session()->get('completed_order');
        if (!$order || $order['input_data']['member_seq'] != $request->session()->get('member_seq')) {
            return redirect('/');
        }

        $request->session()->keep('completed_order');
        return view('pages.mypage.order_complete', $order);
    }
}
