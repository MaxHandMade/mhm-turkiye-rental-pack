<?php
declare(strict_types=1);

namespace MHMTurkiyeRentalPack;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The passages of the regulation this plugin refers to, word for word.
 *
 * "Motorlu Kara Taşıtlarının Kiralanması Hakkında Yönetmelik", Resmî Gazete
 * 15.08.2026, no. 33341. The passages stay in Turkish in every language: they
 * are quotations, and a translation would be a reading of the text.
 */
final class Articles {

	private const QUOTES = array(
		'10/3-a' => 'İşletmenin yetki belgesi, MERSİS ve vergi kimlik numaraları, MERSİS’e kayıtlı işletme adı ve adresi ile ticaret ünvanı veya ESBİS’e kayıtlı işletme adı ve adresi ile adı, soyadı ve T.C. kimlik numarası ya da yabancı kimlik numarası ile vergi kimlik numarası.',
		'10/3'   => 'Kira sözleşmesi, sözleşmenin taraflarca imzalanması veya işletmenin sözleşme teklif ve şartlarını kiracının elektronik ortamda kabulü ile kurulur.',
		'11/3'   => 'İşletme, rezervasyonun kiracı tarafından onaylanmasından hemen önce, rezervasyon onayının ön ödeme yükümlülüğü anlamına geldiği hususunda kiracıyı açık ve anlaşılır şekilde bilgilendirmekle yükümlüdür.',
		'11/7'   => 'Ön ödemeli rezervasyonlarda kiralama tarihi, saati ve yeri ile kiralamaya konu taşıtın segmenti, rezervasyonun yapıldığı tarihte kiracı tarafından hiçbir gerekçe gösterilmeden değiştirilebilir veya rezervasyon iptal edilebilir. Rezervasyonun bu fıkra kapsamında iptal edilmesi durumunda; a) Kiracıdan herhangi bir bedel talep ve tahsil edilemez. Bu hüküm, teslim saatinden önceki yirmi dört saat içinde iptal edilen rezervasyonlar hakkında uygulanmaz.',
		'12/4'   => 'Bu durumda, taşıtın işletme tarafından fiilen teslim alındığı gün içinde taşıt iade belgesi düzenlenerek kiracıya elektronik ortamda gönderilir.',
		'12/5'   => 'Taşıtta kaldığı tespit edilen her türlü eşya aynı gün kiracıya bildirilir ve bildirim tarihinden itibaren en az bir ay süreyle işletmenin iş yerinde muhafaza edilir.',
		'16/3'   => 'İşletme tarafından, hasar ve arıza durumlarında kiracının her an kolayca bildirimde bulunabilmesini sağlamak üzere, internet tabanlı en az bir iletişim yöntemi veya telefon aracılığıyla iletişim imkânı sunulur.',
		'16/6'   => 'Taşıt teslim belgesi kiracıya zamanında verilmeyen veya elektronik ortamda gönderilmeyen kiralamalarda, taşıt iadesinde veya sonrasında taşıtta kiracıdan kaynaklanan hasar ve arıza olduğu ileri sürülemez.',
		'16/10'  => 'Kira süresi boyunca geçerli olmak üzere, kiracının veya ek sürücünün hasar kaynaklı mali sorumlulukları işletme tarafından güvence altına alınır.',
		'21/1-c' => 'Kira sözleşmeleri ile kiralamaya ilişkin diğer belge ve formları, işlemin veya kira sözleşmesinin yapıldığı tarihten itibaren beş yıl süreyle fiziki olarak veya elektronik ortamda doğru ve eksiksiz şekilde saklamak ve her an incelemeye hazır bulundurmak.',
	);

	/**
	 * Every passage, article number => text.
	 *
	 * @return array<string, string>
	 */
	public static function all(): array {
		return self::QUOTES;
	}

	/**
	 * "Article 11/3 provides: «…»", as plain text.
	 *
	 * @param string $article Key of QUOTES.
	 */
	public static function provides( string $article ): string {
		return sprintf(
			/* translators: 1: article number, for example 11/3, 2: the passage, quoted in Turkish */
			__( 'Article %1$s provides: «%2$s»', 'mhm-turkiye-rental-pack' ),
			$article,
			self::QUOTES[ $article ] ?? ''
		);
	}
}
