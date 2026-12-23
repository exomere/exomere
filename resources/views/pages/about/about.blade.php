<?php

$visualFullWidthLayout = true;
?>
@extends('pages.layouts.subLayout')

@section('title', $about['title'])

@section('id', 'about')
@section('visual_title', $about['title'])
@section('visual_sub_title', $about['subtitle'])
@section('visual_background', asset($about['background']))

@section('page-style')
    <style>
    </style>
@endsection
@section('content')

    <div class="relative">
        <nav id="parallax__nav" class="relative bg-white w-full left-0 z-40 lg:absolute lg:top-32 lg:pl-7 lg:bg-transparent lg:left-0 lg:w-auto">
            <ul class="flex flex-row justify-center text-sm text-center text-slate-500 lg:flex-col lg:text-base">
                <li class="relative p-3 basis-1/4"><a class="active" href="/about">{{ __('gnb.about') }}</a>
                </li>
                <li class="relative p-3 basis-1/4"><a class="" href="/about/philosophy">{{ __('gnb.philosophy') }}</a>
                </li>
                <li class="relative p-3 basis-1/4"><a class="" href="/about/history">{{ __('gnb.history') }}</a>
                </li>
                <li class="relative p-3 basis-1/4"><a class="" href="/about/cibi">{{ __('gnb.cibi') }}</a>
                </li>
            </ul>
        </nav>


        <div id="parallax__cont"
             class="overflow-hidden bg-white text-content">
            <section class="pb-32 lg:pb-40">
                <div class="pt-20 px-4 lg:px-44">
                    <div class="relative z-30 text-left tracking-tight flex flex-col xl:flex-row gap-x-16 gap-y-4 justify-between my-10">
                        <h2 class="text-3xl text-head font-semibold leading-tight md:text-4xl break-keep  whitespace-pre-line"
                            data-aos="fade">{{ $about['heading'] }}</h2>
                        <p class="flex-1 w-full md:max-w-4xl xl:max-w-5xl text-sm leading-loose break-keep md:text-xl md:leading-loose
                        whitespace-pre-line "
                           data-aos="fade"
                           data-aos-delay="100">{{ $about['description'] }}</p>
                    </div>
                    <div class="flex flex-col gap-y-1 lg:flex-row lg:gap-x-1">
                        <picture class="lg:basis-1/2 overflow-hidden">
                            <source srcset="{{ asset($about['left']) }}">
                            <img src="{{ asset($about['left']) }}"
                                 alt=""
                                 class="w-full h-full"
                                 data-aos="mix">
                        </picture>
                        <picture class="lg:basis-1/2 overflow-hidden">
                            <source srcset="{{ asset($about['right']) }}">
                            <img src="{{ asset($about['right']) }}"
                                 alt=""
                                 class="w-full h-full"
                                 data-aos="mix">
                        </picture>
                    </div>
                    <div class="h-auto mt-10 overflow-hidden">
                        <picture class="size-full">
                            <source srcset="{{ asset($about['bottom']) }}">
                            <img src="{{ asset($about['bottom']) }}"
                                 alt=""
                                 class=" w-full h-full"
                                 data-aos="mix">
                        </picture>
                    </div>
                </div>
            </section>
        </div>
    </div>

@endsection

@section('page-script')
    <script>

        //fixed nav
        var header = document.querySelector("header");
        var nav = document.getElementById("parallax__nav");
        var headerHeight = header.offsetHeight;
        var navOffset = nav.getBoundingClientRect().top - headerHeight + nav.offsetHeight;
        var prefix = matchMedia("screen and (min-width: 1024px)").matches ? 'lg:' : '';

        $(window).scroll(function () {
            if (window.pageYOffset >= navOffset) {
                nav.classList.remove(prefix + "absolute");
                nav.classList.add(prefix + "fixed", prefix + "top-[" + headerHeight + "px]",);
                nav.classList.remove("relative");
            } else {
                nav.classList.add(prefix + "absolute");
                nav.classList.remove(prefix + "fixed", prefix + "top-[" + headerHeight + "px]",);
                nav.classList.add("relative");
            }
        });

    </script>
@endsection

