"use client";
import {needsSampleLabel} from '../../lib/publicMedia';
import {Link} from 'react-router-dom';
import {MapPin,ShieldCheck,Star} from 'lucide-react';
import {CategoryIcon} from './CategoryIcon';
import type {Business} from '../../types';
import {useI18n} from '../../i18n/LanguageContext';
import {formatNumber,translateCategory,translateArea} from '../../i18n/dictionary';
import '../civic-community.css';
import './organization-card.css';

export function BusinessCard({business}:{business:Business}){
 const {lang,t}=useI18n();
 const bn=lang==='bn';
 const image=business.image?(business.image.startsWith('/')||business.image.startsWith('http')?business.image:'/'+business.image):null;
 const name=bn&&business.bengaliName?business.bengaliName:business.name;
 const secondaryName=bn&&business.bengaliName?business.name:business.bengaliName;
 const place=business.location&&/\p{L}/u.test(business.location)&&business.location.trim()!=='Bangladesh'?translateArea(business.location,lang):'';
 return <Link to={'/business/'+business.slug} className={'entity-card org-card'+(image?' org-card-photo':'')}>
  {image?<img className="org-card-image" src={image} alt={name} loading="lazy" onError={event=>{event.currentTarget.hidden=true;}}/>:<span className="org-card-icon"><CategoryIcon category={business.category} size={22}/></span>}
  <div className="org-card-body">
   <h3>{name}</h3>
   {secondaryName&&secondaryName!==name&&<p className="org-card-second" lang={bn?'en':'bn'}>{secondaryName}</p>}
   <p className="org-card-meta"><span>{translateCategory(business.category,lang)}</span>{needsSampleLabel(business)&&<span className="community-demo-label">{t('Example','উদাহরণ')}</span>}{business.verified&&!business.is_demo&&<span className="org-card-verified"><ShieldCheck size={14} aria-hidden="true"/>{t('Verified','যাচাইকৃত')}</span>}</p>
   <p className="org-card-place"><MapPin size={15} aria-hidden="true"/>{place||t('Area not recorded yet','এলাকা এখনও যোগ হয়নি')}</p>
  </div>
  <div className="org-card-rating">{business.reviewCount>0?<><Star size={16} fill="currentColor" aria-hidden="true"/><strong>{formatNumber(business.rating,lang,{minimumFractionDigits:1,maximumFractionDigits:1})}</strong><span>{formatNumber(business.reviewCount,lang)} {bn?'টি রিভিউ':business.reviewCount===1?'review':'reviews'}</span></>:<span>{t('No reviews yet. Be the first.','এখনও রিভিউ নেই। প্রথমটি আপনিই লিখুন।')}</span>}</div>
 </Link>;
}
