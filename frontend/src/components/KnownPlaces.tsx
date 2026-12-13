"use client";
import {useEffect,useState} from 'react';
import {Link} from 'react-router-dom';
import {ArrowRight,MapPin} from 'lucide-react';
import {api} from '../services/api';
import {translateArea} from '../i18n/dictionary';
import './known-places.css';

type Place={id:number;slug:string;name:string;bengaliName?:string|null;bengali_name?:string|null;location?:string|null;image?:string|null};

/** Real directory listings with a licensed photo. Renders nothing until there are enough to fill a row. */
export function KnownPlaces({lang}:{lang:'en'|'bn'}){
 const bn=lang==='bn'; const [places,setPlaces]=useState<Place[]>([]);
 useEffect(()=>{
  let active=true;
  api<{data:Place[]}>('/businesses?with_photo=1&limit=8').then(result=>{if(active)setPlaces(result.data.filter(place=>place.image));}).catch(()=>{/* The rest of the homepage does not depend on this row. */});
  return()=>{active=false;};
 },[]);
 if(places.length<4)return null;
 return <section className="known-places" aria-labelledby="known-places-heading">
  <header><div><span className="civic-kicker">{bn?'চেনা জায়গা':'PLACES YOU MAY KNOW'}</span><h2 id="known-places-heading">{bn?'এখানে গিয়েছেন? আপনার অভিজ্ঞতা লিখুন।':'Been to one of these? Tell others how it was.'}</h2></div><Link className="civic-text-link" to="/search?view=businesses">{bn?'সব প্রতিষ্ঠান দেখুন':'See all organizations'}<ArrowRight size={16} aria-hidden="true"/></Link></header>
  <ul>{places.map(place=>{
   const name=(bn&&(place.bengaliName||place.bengali_name))||place.name;
   return <li key={place.id}><Link to={'/business/'+place.slug}><img src={place.image!} alt="" loading="lazy" width={720} height={450}/><strong>{name}</strong><span><MapPin size={13} aria-hidden="true"/>{translateArea(place.location??'',lang)}</span></Link></li>;
  })}</ul>
 </section>;
}
