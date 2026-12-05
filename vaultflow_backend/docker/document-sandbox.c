/* Linux native document sandbox. Fail closed if Landlock or seccomp cannot be installed. */
#define _GNU_SOURCE
#include <errno.h>
#include <fcntl.h>
#include <linux/landlock.h>
#include <linux/filter.h>
#include <linux/seccomp.h>
#include <linux/audit.h>
#include <stddef.h>
#include <stdint.h>
#include <stdio.h>
#include <stdlib.h>
#include <sys/prctl.h>
#include <sys/syscall.h>
#include <unistd.h>

#ifndef LANDLOCK_ACCESS_FS_REFER
#define LANDLOCK_ACCESS_FS_REFER (1ULL << 13)
#endif
#ifndef LANDLOCK_ACCESS_FS_TRUNCATE
#define LANDLOCK_ACCESS_FS_TRUNCATE (1ULL << 14)
#endif
#define READONLY (LANDLOCK_ACCESS_FS_EXECUTE|LANDLOCK_ACCESS_FS_READ_FILE|LANDLOCK_ACCESS_FS_READ_DIR)
static void die(void) { fputs("Document sandbox unavailable\n",stderr); _exit(125); }
static void allow(int fd,const char *path,uint64_t access) {
    int p=open(path,O_PATH|O_CLOEXEC);
    if(p<0) { if(errno==ENOENT) return; die(); }
    struct landlock_path_beneath_attr rule={.allowed_access=access,.parent_fd=p};
    if(syscall(SYS_landlock_add_rule,fd,LANDLOCK_RULE_PATH_BENEATH,&rule,0)) die();
    close(p);
}
#define DENY(n) BPF_JUMP(BPF_JMP|BPF_JEQ|BPF_K,(n),0,1), BPF_STMT(BPF_RET|BPF_K,SECCOMP_RET_ERRNO|EPERM)
int main(int argc,char **argv) {
    if(argc<2) die();
    if(prctl(PR_SET_NO_NEW_PRIVS,1,0,0,0)) die();
    int abi=syscall(SYS_landlock_create_ruleset,NULL,0,LANDLOCK_CREATE_RULESET_VERSION);
    if(abi<3) die();
    uint64_t handled=(1ULL<<15)-1;
    struct landlock_ruleset_attr attr={.handled_access_fs=handled};
    int fd=syscall(SYS_landlock_create_ruleset,&attr,sizeof(attr),0);
    if(fd<0) die();
    const char *dirs[]={"/usr/bin","/bin","/usr/local/bin","/usr/lib","/usr/lib64","/lib","/lib64","/usr/local/lib","/usr/share/fonts","/usr/share/fontconfig","/usr/share/poppler","/usr/share/tesseract-ocr","/usr/share/tessdata","/usr/local/share/tessdata","/etc/fonts","/var/cache/fontconfig",NULL};
    for(int i=0;dirs[i];i++) allow(fd,dirs[i],READONLY);
    allow(fd,"/etc/ld.so.cache",LANDLOCK_ACCESS_FS_READ_FILE);
    allow(fd,"/etc/localtime",LANDLOCK_ACCESS_FS_READ_FILE);
    allow(fd,"/dev/null",LANDLOCK_ACCESS_FS_READ_FILE|LANDLOCK_ACCESS_FS_WRITE_FILE);
    allow(fd,"/dev/urandom",LANDLOCK_ACCESS_FS_READ_FILE);
    /* No /tmp, application, home, /proc, /sys, or general /etc permissions. */
    if(syscall(SYS_landlock_restrict_self,fd,0)) die();
    close(fd);
    if(syscall(SYS_close_range,3U,~0U,0)) die();
#if defined(__x86_64__)
#define ARCH AUDIT_ARCH_X86_64
#elif defined(__aarch64__)
#define ARCH AUDIT_ARCH_AARCH64
#else
#error unsupported architecture
#endif
    struct sock_filter filter[]={
        BPF_STMT(BPF_LD|BPF_W|BPF_ABS,offsetof(struct seccomp_data,arch)),
        BPF_JUMP(BPF_JMP|BPF_JEQ|BPF_K,ARCH,1,0),
        BPF_STMT(BPF_RET|BPF_K,SECCOMP_RET_KILL_PROCESS),
        BPF_STMT(BPF_LD|BPF_W|BPF_ABS,offsetof(struct seccomp_data,nr)),
#if defined(__x86_64__)
        BPF_JUMP(BPF_JMP|BPF_JGE|BPF_K,0x40000000,0,1),
        BPF_STMT(BPF_RET|BPF_K,SECCOMP_RET_KILL_PROCESS),
#endif
        DENY(SYS_socket),DENY(SYS_socketpair),DENY(SYS_connect),DENY(SYS_bind),
        DENY(SYS_listen),DENY(SYS_accept),DENY(SYS_accept4),
        DENY(SYS_sendto),DENY(SYS_sendmsg),DENY(SYS_recvmsg),
        DENY(SYS_ptrace),DENY(SYS_process_vm_readv),DENY(SYS_process_vm_writev),
        DENY(SYS_io_uring_setup),DENY(SYS_io_uring_enter),DENY(SYS_io_uring_register),
        DENY(SYS_mount),DENY(SYS_umount2),DENY(SYS_unshare),DENY(SYS_setns),
        BPF_STMT(BPF_RET|BPF_K,SECCOMP_RET_ALLOW)
    };
    struct sock_fprog prog={.len=(unsigned short)(sizeof(filter)/sizeof(filter[0])),.filter=filter};
    if(prctl(PR_SET_SECCOMP,SECCOMP_MODE_FILTER,&prog)) die();
    execvp(argv[1],argv+1); die();
}
