"use client";
import {useEffect,useState} from 'react';
import {Link} from 'react-router-dom';
import {ArrowRight,MapPin} from 'lucide-react';
import {api} from '../services/api';
import {translateArea} from '../i18n/dictionary';
import './known-places.css';


type Place={id:number;slug:string;name:string;category?:string;bengaliName?:string|null;bengali_name?:string|null;location?:string|null;image?:string|null};

const ROW=8;
const TYPES=[
 {key:'Products',en:'Shopping',bn:'কেনাকাটা'},
 {key:'Businesses & Services',en:'Places & services',bn:'জায়গা ও সেবা'},
 {key:'Hospitals & Clinics',en:'Hospitals',bn:'হাসপাতাল'},
 {key:'Universities & Education',en:'Education',bn:'শিক্ষা'},
] as const;

/** "All" takes places from every type in turn, so no single type can fill the row. */
function fromEveryType(places:Place[]){
 const known=TYPES.map(type=>places.filter(place=>place.category===type.key));
 const queues=[...known,places.filter(place=>!TYPES.some(type=>type.key===place.category))];
 const picked:Place[]=[];
 while(picked.length<ROW&&queues.some(queue=>queue.length))for(const queue of queues){const next=queue.shift();if(next&&picked.length<ROW)picked.push(next);}
 return picked;
}

/** Real directory listings with a licensed photo. Renders nothing until there are enough to fill a row. */
export function KnownPlaces({lang}:{lang:'en'|'bn'}){
 const bn=lang==='bn'; const [places,setPlaces]=useState<Place[]>([]); const [type,setType]=useState('');
 useEffect(()=>{
  let active=true;
  api<{data:Place[]}>('/businesses?with_photo=1&limit=50').then(result=>{if(active)setPlaces(result.data.filter(place=>place.image));}).catch(()=>{/* The rest of the homepage does not depend on this row. */});
  return()=>{active=false;};
 },[]);
 if(places.length<4)return null;
 const types=TYPES.filter(item=>places.some(place=>place.category===item.key));
 const shown=type?places.filter(place=>place.category===type).slice(0,ROW):fromEveryType(places);
 return <section className="known-places" aria-labelledby="known-places-heading">
  <header><div><span className="civic-kicker">{bn?'চেনা জায়গা':'PLACES YOU MAY KNOW'}</span><h2 id="known-places-heading">{bn?'এখানে গিয়েছেন? আপনার অভিজ্ঞতা লিখুন।':'Been to one of these? Tell others how it was.'}</h2></div><Link className="civic-text-link" to="/search?view=businesses">{bn?'সব প্রতিষ্ঠান দেখুন':'See all organizations'}<ArrowRight size={16} aria-hidden="true"/></Link></header>
  {types.length>1&&<div className="known-places-types" role="group" aria-label={bn?'ধরন অনুযায়ী দেখুন':'Show by type'}>{[{key:'',en:'All',bn:'সব'},...types].map(item=><button key={item.key} type="button" aria-pressed={type===item.key} onClick={()=>setType(item.key)}>{bn?item.bn:item.en}</button>)}</div>}
  <ul>{shown.map(place=>{
   const name=(bn&&(place.bengaliName||place.bengali_name))||place.name;
   return <li key={place.id}><Link to={'/business/'+place.slug}><img src={place.image!} alt="" loading="lazy" width={720} height={450}/><strong>{name}</strong><span><MapPin size={13} aria-hidden="true"/>{translateArea(place.location??'',lang)}</span></Link></li>;
  })}</ul>
 </section>;
}
