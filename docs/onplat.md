# 온플랫 카드 승인 전환

쇼핑몰은 온플랫 PAYMENT v1.5의 서버 간 승인과 승인 결과 조회를 사용한다. 서비스에서 수기비생 방식과 유효기간 YYMM을 지원하는지 확인한다. 정산 관리자 로그인 정보와 웹 키는 사용하지 않는다.

ERP 주문 등록과 수정은 카드사, 금액, 할부, 명의자, 카드번호, 기존 승인번호와 승인일을 주문에만 기록한다. 별표로 가린 카드번호는 별표와 구분 기호를 포함한 입력값 그대로 card_number에 저장하고 화면과 인쇄물에 표시한다. 가리지 않은 전체 번호는 공백과 하이픈을 제거한 후 Laravel Crypt로 암호화해 card_number_encrypted에 저장하며 화면과 인쇄물에는 끝 4자리만 표시한다. 기존에 끝 4자리만 기록한 주문에는 전체 번호가 없다. ERP는 HTTPS로 제공하고 요청 본문을 로깅하지 않는다. APP_KEY 교체 시 기존 암호문을 복호화할 수 있도록 키를 관리한다. 카드 내역을 여러 건 등록해도 온플랫 승인이나 조회를 요청하지 않는다. 카드 비밀번호, 유효기간, 생년월일, 사업자등록번호는 입력받지 않는다.

## 배포 순서

1. 기존에 확인한 온플랫 담당자 연락처로 신규 API 도메인과 EXOMERE 정산 계정을 확인한다. 운영 서버의 비밀 설정에 새로 발급받은 API Secret Key를 등록한다. 실제 키를 Git이나 배포 로그에 남기지 않는다.
2. 모든 총판을 EXOMERE로 통합할 때는 아래 설정을 사용한다. 예시의 자리표시자를 실제 키로 바꾼다.

   ```dotenv
   ONPLAT_API_KEY=<EXOMERE_SECRET_KEY>
   ONPLAT_DIRECTOR_KEYS='{}'
   ```

3. 새 코드로 결제를 받기 전에 대상 DB를 확인하고 신규 거래 테이블을 생성한다. 설정 캐시와 주문 화면을 갱신한다.

   ```sh
   php artisan migrate --path=database/migrations/2026_12_23_000001_create_onplat_payments_table.php --force
   php artisan config:cache
   php artisan view:clear
   ```

4. 관리자와 쇼핑몰에서 기존에 열어 둔 주문서를 새로고침한다. 프록시 환경에서는 실제 고객 IP가 전달되는지 확인한다. 승인 테스트 후 온플랫 관리자에서 가맹점, 금액, 승인번호와 거래번호를 대조한다. 운영 요청 본문 및 Authorization 헤더가 로그에 남지 않도록 확인한다.

## 총판별 분리

기존 총판의 pg_code가 로그인 세션의 director_code로 전달된다. 예를 들어 총판 12345만 별도 정산하려면 아래처럼 변경하고 설정 캐시를 다시 생성한다. 로그인한 사용자의 총판 코드 자체를 바꿨다면 다시 로그인한다.

```dotenv
ONPLAT_DIRECTOR_KEYS='{"12345":"<DIRECTOR_SECRET_KEY>"}'
```

목록에 없는 코드는 공통 키를 사용한다. 코드가 없으면 기존 기본 코드 29151을 사용한다. 명시한 총판의 키가 비어 있으면 해당 결제를 차단한다. 기존 거래는 원래 승인한 계정에서 확인한다.

## 거래 대조

기존 ex_card_payment 기록은 유지한다. 쇼핑몰의 신규 승인 기록은 onplat_payments에 저장하며 주문 저장 후 order_id로 연결한다. 주문 카드 정보의 track_id가 온플랫 주문번호다. 기존 거래를 조회하는 별도 보고서가 있다면 신규 테이블도 포함한다.

아래 조회로 결과 미확정 건과 주문 연결 전 승인 건을 확인한다. 진행 중인 요청도 일시적으로 표시된다.

```sql
SELECT track_id, trx_day, director_code, account, amount, status, result_code, trx_id, auth_code
FROM onplat_payments
WHERE status = 'pending' OR (status = 'approved' AND order_id IS NULL)
ORDER BY created_at DESC;
```

쇼핑몰의 동일 주문서 재제출은 차단된다. 새 주문서를 열면 새 참조번호가 발급되므로 미확정 건은 재결제 전에 원래 계정에서 거래일과 주문번호로 확인한다. 이전에 ERP에서 승인한 거래가 있다면 관리자가 원거래를 대조해 필요한 취소를 처리한다. 승인 결과 조회로 취소 여부를 판정할 수 없다.

기존 주문 JSON에 저장된 민감정보는 이번 테이블 생성으로 삭제되지 않는다. 기존 자료의 접근 권한과 백업을 점검하고 별도로 정리한다.
