"use client";
import {useEffect,useState} from 'react';
import {Link} from 'react-router-dom';
import {Star} from 'lucide-react';
import {api} from '../services/api';
import {formatNumber} from '../i18n/dictionary';
import './known-places.css';

type Example={id:number;slug:string;name:string;bengaliName?:string|null;image?:string|null;rating:number;reviewCount:number};

/** Fictional organizations that show visitors what a busy page looks like. Always labelled. */
export function ExamplePlaces({lang}:{lang:'en'|'bn'}){
 const bn=lang==='bn'; const [places,setPlaces]=useState<Example[]>([]);
 useEffect(()=>{
  let active=true;
  api<{data:Example[]}>('/businesses?examples=1&limit=12').then(result=>{if(active)setPlaces(result.data.filter(place=>place.image));}).catch(()=>{/* Optional row. */});
  return()=>{active=false;};
 },[]);
 if(places.length<4)return null;
 return <section className="known-places example-places" aria-labelledby="example-places-heading">
  <header><div><h2 id="example-places-heading">{bn?'রিভিউসহ একটি পাতা কেমন দেখায়':'See what a reviewed page looks like'}</h2><p>{bn?'এগুলো কাল্পনিক উদাহরণ। খুলে দেখুন রিভিউ, আলোচনা ও কেস কীভাবে কাজ করে।':'These are made-up examples. Open one to see how reviews, conversations and cases work.'}</p></div></header>
  <ul tabIndex={0} aria-label={bn?'উদাহরণ প্রতিষ্ঠান':'Example organizations'}>{places.map(place=><li key={place.id}><Link to={'/business/'+place.slug}><img src={place.image!} alt="" loading="lazy" width={640} height={400}/><strong>{(bn&&place.bengaliName)||place.name}</strong><span><span className="community-demo-label">{bn?'উদাহরণ':'Example'}</span>{place.reviewCount>0&&<><Star size={14} fill="currentColor" aria-hidden="true"/>{formatNumber(place.rating,lang,{minimumFractionDigits:1,maximumFractionDigits:1})} <small>({formatNumber(place.reviewCount,lang)})</small></>}</span></Link></li>)}</ul>
 </section>;
}
