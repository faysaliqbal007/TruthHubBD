import {Building2,GraduationCap,HeartPulse,ShoppingBag,Stethoscope,Truck} from 'lucide-react';

/** One icon per directory category, used wherever an organization has no photo. */
export function CategoryIcon({category,size}:{category?:string|null;size:number}){
 const value=(category??'').toLowerCase();
 const Icon=value.includes('hospital')||value.includes('health')?HeartPulse:value.includes('doctor')?Stethoscope:value.includes('universit')||value.includes('education')?GraduationCap:value.includes('product')||value.includes('shop')?ShoppingBag:value.includes('courier')||value.includes('logistic')?Truck:Building2;
 return <Icon size={size} aria-hidden="true"/>;
}
