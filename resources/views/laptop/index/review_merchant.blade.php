<?php echo '<?xml version="1.0" encoding="UTF-8"?>'; ?>
<feed xmlns:vc="http://www.w3.org/2007/XMLSchema-versioning" xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance" xsi:noNamespaceSchemaLocation="http://www.google.com/shopping/reviews/schema/product/2.3/product_reviews.xsd">
    <publisher>
        <name>Thanh Hương Technology</name>
        <favicon>{{ url('/favicon.ico') }}</favicon>
    </publisher>
    <reviews>
        @foreach($reviews as $review)
            @if($review->config && $review->config->color && $review->config->color->product)
                @php
                    $config = $review->config;
                    $product = $config->color->product;
                @endphp

                @if($product->active == 1 && $config->active == 1)
                    @php
                        $safeCdata = function ($val) {
                            return str_replace(']]>', ']]&gt;', trim(html_entity_decode((string) $val, ENT_QUOTES, 'UTF-8')));
                        };
                        $reviewerName = $safeCdata($review->name);
                        $reviewContent = $safeCdata(strip_tags((string) $review->description));
                        $reviewDate = \Carbon\Carbon::parse($review->created_at)->toIso8601String();
                        $rating = $review->review > 0 ? $review->review : 5;

                        $productName = $safeCdata($product->name);
                        $productUrl = url("/" . $product->type . "/" . $config->slug);
                        $sku = $safeCdata(explode(';', $config->masanpham ?? $product->masanpham ?? '')[0]);

                        $brandParam = $product->parameter->first(function ($p) {
                            return $p->slug_name === 'hang-san-xuat' && trim((string) $p->value) !== '' && $p->slug_value !== 'hang-san-xuat';
                        });
                        $brand = $brandParam ? $safeCdata($brandParam->value) : 'Thanh Hương Technology';
                        
                        $reviewerId = null;
                        if (!empty($review->email)) {
                            $reviewerId = md5(trim(strtolower($review->email)));
                        } elseif (!empty($review->phone)) {
                            $reviewerId = md5(trim($review->phone));
                        }
                    @endphp

                    <review>
                        <review_id>{{ $review->id }}</review_id>
                        <reviewer>
                            @if($reviewerName)
                                <name><![CDATA[{!! $reviewerName !!}]]></name>
                            @else
                                <name is_anonymous="true">Khách hàng ẩn danh</name>
                            @endif
                            
                            @if($reviewerId)
                                <reviewer_id>{{ $reviewerId }}</reviewer_id>
                            @endif
                        </reviewer>
                        <review_timestamp>{{ $reviewDate }}</review_timestamp>
                        <content><![CDATA[{!! $reviewContent !!}]]></content>
                        
                        <!-- FIX 1: THÊM REVIEW_URL LOẠI GROUP -->
                        <review_url type="group"><![CDATA[{!! $productUrl !!}]]></review_url>
                        
                        <ratings>
                            <overall min="1" max="5">{{ $rating }}</overall>
                        </ratings>
                        <products>
                            <product>
                                <product_ids>
                                    @if($sku)
                                    <!-- FIX 2: BỔ SUNG MPNS ĐỂ GOOGLE MATCHING ĐÚNG SẢN PHẨM -->
                                    <mpns>
                                        <mpn><![CDATA[{!! $sku !!}]]></mpn>
                                    </mpns>
                                    <skus>
                                        <sku><![CDATA[{!! $sku !!}]]></sku>
                                    </skus>
                                    @endif
                                    <brands>
                                        <brand><![CDATA[{!! $brand !!}]]></brand>
                                    </brands>
                                </product_ids>
                                <product_name><![CDATA[{!! $productName !!}]]></product_name>
                                <product_url><![CDATA[{!! $productUrl !!}]]></product_url>
                            </product>
                        </products>
                    </review>
                @endif
            @endif
        @endforeach
    </reviews>
</feed>