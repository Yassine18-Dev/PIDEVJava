<?php
namespace App\Service;
use App\Entity\Tournoi;use Stripe\Checkout\Session;use Stripe\Stripe;
class StripePaymentService{
 public function __construct(private string $successUrl='http://localhost:8000/payment/success?session_id={CHECKOUT_SESSION_ID}',private string $cancelUrl='http://localhost:8000/payment/cancel'){}
 private function init():void{ $key=$_ENV['STRIPE_SECRET_KEY']??$_SERVER['STRIPE_SECRET_KEY']??null; if(!$key)throw new \RuntimeException('Variable STRIPE_SECRET_KEY introuvable.'); Stripe::setApiKey($key);}
 public function createSession(Tournoi $tournoi,int $userId):Session{ $this->init(); $amount=(int)round(((float)$tournoi->getPrixFinal())*100); return Session::create(['mode'=>'payment','success_url'=>$this->successUrl,'cancel_url'=>$this->cancelUrl,'metadata'=>['tournoi_id'=>(string)$tournoi->getId(),'user_id'=>(string)$userId],'line_items'=>[['quantity'=>1,'price_data'=>['currency'=>'eur','unit_amount'=>$amount,'product_data'=>['name'=>'Inscription tournoi #'.$tournoi->getId().' - '.$tournoi->getNom()]]]]]);}
 public function isPaid(string $sessionId):bool{ $this->init(); $session=Session::retrieve($sessionId); return strtolower((string)$session->payment_status)==='paid';}
 public function retrieve(string $sessionId):Session{ $this->init(); return Session::retrieve($sessionId);}
}
